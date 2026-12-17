<?php

namespace App\Console\Commands;

use DomainException;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Modules\Core\Services\AuditLogService;
use Modules\Core\Services\SettlementEngine;
use Modules\Core\Support\Money;
use Modules\Settlement\Models\Settlement;
use Modules\Trip\Models\Trip;

/**
 * Records every open payment of finished trips as paid, for trips that were
 * settled long before they were entered here. Each payment is logged like one
 * made on the site and can be reversed there. The output holds no names or
 * amounts because the workflow that runs this has a public log.
 */
class SettleTrips extends Command
{
    protected $signature = 'ledger:settle {trips : Trip IDs, separated by commas} {--check : Try everything, then undo it}';

    protected $description = 'Mark every open payment of finished trips as paid';

    public function handle(SettlementEngine $engine, AuditLogService $auditLog): int
    {
        $ids = array_map(intval(...), explode(',', $this->argument('trips')));

        DB::beginTransaction();

        try {
            foreach ($ids as $id) {
                $trip = Trip::findOrFail($id);

                if (! $trip->isClosed()) {
                    throw new DomainException('the trip is not finished yet.');
                }

                $engine->generateSettlements($trip);
                $open = $trip->settlements()->where('status', '!=', 'paid')->with(['payer.user', 'receiver.user'])->get();
                $open->each(fn (Settlement $payment) => $this->pay($payment, $trip, $auditLog));

                if ($engine->ledger($trip)->contains(fn ($row) => Money::toMinor($row->net) !== 0)) {
                    throw new DomainException('a balance is still open.');
                }

                $this->line("Trip {$id}: {$open->count()} payments recorded, everybody is at zero");
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('Nothing was changed. Trip '.($id ?? '?').': '.($e instanceof DomainException ? $e->getMessage() : class_basename($e)));

            return self::FAILURE;
        }

        $this->option('check') ? DB::rollBack() : DB::commit();
        $this->info($this->option('check') ? 'Check passed. Nothing was saved.' : 'All trips are settled.');

        return self::SUCCESS;
    }

    private function pay(Settlement $payment, Trip $trip, AuditLogService $auditLog): void
    {
        $left = Money::toMinor($payment->amount) - Money::toMinor($payment->paid_amount);

        $payment->update([
            'paid_amount' => $payment->amount,
            'status' => 'paid',
            'payment_note' => $payment->payment_note ?? 'Marked as settled',
            'settled_at' => now(),
        ]);

        $auditLog->log($trip->id, $trip->user_id, 'payment_recorded', null, [
            'payer' => $payment->payer->display_name,
            'receiver' => $payment->receiver->display_name,
            'amount' => Money::toDecimal($left),
        ]);
    }
}
