<?php

namespace App\Console\Commands;

use App\Models\User;
use DomainException;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Modules\Core\Models\Category;
use Modules\Core\Services\AuditLogService;
use Modules\Core\Services\ExpenseSplitService;
use Modules\Core\Services\SettlementEngine;
use Modules\Core\Support\Money;
use Modules\Member\Services\PeopleDirectory;
use Modules\Settlement\Models\Settlement;
use Modules\Trip\Models\Trip;
use Modules\Trip\Models\TripMember;

/**
 * Brings in finished trips that were kept somewhere else, such as a spreadsheet.
 *
 * The file states what every trip should add up to. Either all of it matches
 * afterwards or nothing is saved. Trips the owner already has are left alone,
 * so running it twice is safe. The output holds no names or amounts because the
 * workflow that runs this has a public log.
 */
class ImportTrips extends Command
{
    protected $signature = 'ledger:import {file : JSON file with the trips} {--check : Try everything, then undo it}';

    protected $description = 'Import finished trips with their people, expenses and payments';

    public function handle(): int
    {
        $data = json_decode((string) file_get_contents($this->argument('file')), true, flags: JSON_THROW_ON_ERROR);
        $owner = User::where('email', $data['owner_email'])->sole();

        DB::beginTransaction();

        try {
            foreach ($data['trips'] as $i => $row) {
                $this->line(sprintf('Trip %d of %d: %s', $i + 1, count($data['trips']), $this->import($row, $owner)));
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('Nothing was imported. Trip '.(($i ?? 0) + 1).': '.($e instanceof DomainException ? $e->getMessage() : class_basename($e)));

            return self::FAILURE;
        }

        $this->option('check') ? DB::rollBack() : DB::commit();
        $this->info($this->option('check') ? 'Check passed. Nothing was saved.' : 'Import finished.');

        return self::SUCCESS;
    }

    private function import(array $row, User $owner): string
    {
        if (Trip::where('user_id', $owner->id)->where('name', $row['name'])->exists()) {
            return 'already there, skipped';
        }

        $trip = Trip::create([
            ...Arr::only($row, ['name', 'destination', 'description', 'trip_type', 'start_date', 'end_date']),
            'status' => 'completed',
            'user_id' => $owner->id,
        ]);
        // The trip list shows the newest first, so old trips belong further down
        $trip->timestamps = false;
        $trip->forceFill(['created_at' => $row['listed_on']])->save();
        $trip->timestamps = true;

        $members = $this->addPeople($trip, $row, $owner);
        $cars = collect($row['cars'] ?? [])->map(fn (array $names, string $car) => $trip->carGroups()->create([
            'name' => $car,
            'member_ids' => array_map(fn ($name) => $members[$name]->id, $names),
        ]));

        foreach ($row['expenses'] as $expense) {
            $this->addExpense($trip, $expense, $members, $cars[$expense['car'] ?? ''] ?? null, $owner);
        }

        foreach ($row['payments'] ?? [] as $payment) {
            Settlement::create([
                'trip_id' => $trip->id,
                'payer_member_id' => $members[$payment['from']]->id,
                'receiver_member_id' => $members[$payment['to']]->id,
                'amount' => $payment['amount'],
                'paid_amount' => $payment['amount'],
                'status' => 'partial',
                'payment_note' => $payment['note'] ?? null,
            ]);
        }

        $engine = app(SettlementEngine::class);
        $engine->generateSettlements($trip);
        $this->verify($trip->refresh(), $row['expected'], $members, $engine);

        app(AuditLogService::class)->log($trip->id, $owner->id, 'trip_created');

        return sprintf('%d people, %d expenses, totals match', count($members), count($row['expenses']));
    }

    /**
     * Everybody is added without an invite: these trips are over, and nobody
     * should get an email or a pending request because of them.
     *
     * @return array<string, TripMember>
     */
    private function addPeople(Trip $trip, array $row, User $owner): array
    {
        $members = [$row['owner_name'] => $trip->members()->create([
            'user_id' => $owner->id,
            'role' => 'admin',
            'invite_status' => 'accepted',
            'is_active' => true,
            'joined_at' => now(),
        ])];

        foreach ($row['people'] as $name) {
            $person = app(PeopleDirectory::class)->findOrAdd($owner->id, ['name' => $name], $trip);
            $members[$name] = $trip->members()->create([
                'person_id' => $person->id,
                'guest_name' => $person->name,
                'guest_phone' => $person->phone,
                'upi_id' => $person->upi_id,
                'role' => 'member',
                'invite_status' => 'accepted',
                'is_active' => true,
                'joined_at' => now(),
            ]);
        }

        return $members;
    }

    private function addExpense(Trip $trip, array $row, array $members, $car, User $owner): void
    {
        // Who shares it: a list of names, or names with how many parts each pays for
        $parts = $row['shared_by'] ?? [];
        $parts = array_is_list($parts) ? array_fill_keys($parts, 1) : $parts;
        $type = match (true) {
            $row['personal'] ?? false => 'personal',
            $car !== null => 'per_car',
            count(array_unique($parts)) > 1 => 'percentage',
            default => 'equal',
        };

        if ($type === 'equal' && $parts === []) {
            throw new DomainException('an expense is shared by nobody.');
        }

        $splits = [];
        foreach ($parts as $name => $part) {
            $splits[$members[$name]->id] = $type === 'percentage' ? round($part * 100 / array_sum($parts), 2) : 1;
        }

        app(ExpenseSplitService::class)->createWithSplits($trip, [
            ...Arr::only($row, ['title', 'amount', 'note', 'expense_date']),
            'trip_id' => $trip->id,
            'paid_by_member_id' => $members[$row['paid_by']]->id,
            'category_id' => Category::where('name', $row['category'])->value('id'),
            'car_group_id' => $type === 'per_car' ? $car->id : null,
            'split_type' => $type,
            'created_by' => $owner->id,
            'approval_status' => 'approved',
            'approved_by' => $owner->id,
            'approved_at' => now(),
        ], $splits, $type === 'per_car' ? $car : null);
    }

    /** Compare with what the source says. Shares may differ by a paisa per expense. */
    private function verify(Trip $trip, array $expected, array $members, SettlementEngine $engine): void
    {
        if (Money::toMinor($trip->total_spend) !== Money::toMinor($expected['total'])) {
            throw new DomainException('the total does not match.');
        }

        if ($engine->unbalancedExpenses($trip)->isNotEmpty()) {
            throw new DomainException('the shares of an expense do not add up.');
        }

        $ledger = $engine->ledger($trip);

        foreach ($members as $name => $member) {
            $position = $ledger[$member->id];

            if (Money::toMinor($position->paid) !== Money::toMinor($expected['paid'][$name] ?? 0)) {
                throw new DomainException('what somebody paid does not match.');
            }
            if (abs(Money::toMinor($position->net) - Money::toMinor($expected['balance'][$name] ?? 0)) > $trip->expenses()->count()) {
                throw new DomainException('a balance does not match.');
            }
        }

        if ($engine->outdatedPlans([$trip->id])->isNotEmpty()) {
            throw new DomainException('the payment plan does not clear the balances.');
        }
    }
}
