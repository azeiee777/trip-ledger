<?php

namespace Modules\Core\Services;

use DomainException;
use Illuminate\Support\Facades\DB;
use Modules\Core\Support\Money;
use Modules\Expense\Models\Expense;
use Modules\Expense\Models\ExpenseSplit;
use Modules\Trip\Models\CarGroup;
use Modules\Trip\Models\Trip;

class ExpenseSplitService
{
    /**
     * Create an expense with its splits inside a single transaction.
     * Handles equal, custom, percentage, per_car, and personal split types.
     */
    public function createWithSplits(Trip $trip, array $data, array $splits = [], ?CarGroup $carGroup = null): Expense
    {
        return DB::transaction(function () use ($trip, $data, $splits, $carGroup) {
            $expense = Expense::create($data);

            $this->writeSplits($expense, $trip, $splits, $carGroup);
            $trip->refreshTotals();

            return $expense;
        });
    }

    /**
     * Update an expense and regenerate its splits.
     */
    public function updateWithSplits(Expense $expense, Trip $trip, array $data, array $splits = [], ?CarGroup $carGroup = null): Expense
    {
        return DB::transaction(function () use ($expense, $trip, $data, $splits, $carGroup) {
            $involved = $expense->splits()->pluck('trip_member_id')->all();

            $expense->update($data);
            ExpenseSplit::where('expense_id', $expense->id)->delete();

            $this->writeSplits($expense, $trip, $splits, $carGroup, $involved);
            $trip->refreshTotals();

            return $expense->fresh();
        });
    }

    /** @param  array<int>  $involved  Members who already shared this expense before an edit. */
    private function writeSplits(Expense $expense, Trip $trip, array $splits, ?CarGroup $carGroup, array $involved = []): void
    {
        // Personal expenses never touch the group ledger, so they have no splits.
        if ($expense->isPersonal()) {
            return;
        }

        $total = Money::toMinor($expense->amount);

        $shares = match ($expense->split_type) {
            'equal' => $this->equalShares($total, $trip, $splits),
            'custom' => array_map(Money::toMinor(...), $splits),
            'percentage' => $this->percentageShares($total, $splits),
            'per_car' => $this->carShares($total, $trip, $carGroup, $involved),
        };

        // Last line of defence: an expense whose shares do not add up silently
        // corrupts every balance on the trip, so refuse to store it.
        if (array_sum($shares) !== $total) {
            throw new DomainException('The split does not add up to the expense amount.');
        }

        foreach ($shares as $memberId => $share) {
            ExpenseSplit::create([
                'expense_id' => $expense->id,
                'trip_member_id' => (int) $memberId,
                'share_amount' => Money::toDecimal($share),
                'share_percentage' => $expense->split_type === 'percentage' ? (float) ($splits[$memberId] ?? 0) : null,
                'is_excluded' => $share === 0,
            ]);
        }
    }

    /**
     * Equal split between the selected members, or every active member when
     * nobody was selected explicitly.
     *
     * @return array<int, int>
     */
    private function equalShares(int $total, Trip $trip, array $selected): array
    {
        $memberIds = $selected === []
            ? $trip->activeMembers()->orderBy('id')->pluck('id')
            : $trip->members()->whereIn('id', array_keys($selected))->orderBy('id')->pluck('id');

        return $this->shareEvenly($total, $memberIds->all());
    }

    /** @return array<int, int> */
    private function percentageShares(int $total, array $percentages): array
    {
        // 33.33 % becomes 3333 hundredths, keeping the weights integral.
        return Money::allocate($total, array_map(Money::toMinor(...), $percentages));
    }

    /** @return array<int, int> */
    private function carShares(int $total, Trip $trip, ?CarGroup $carGroup, array $involved): array
    {
        $memberIds = $trip->members()
            ->whereIn('id', $carGroup?->member_ids ?? [])
            ->where(fn ($q) => $q->where('is_active', true)->orWhereIn('id', $involved))
            ->orderBy('id')
            ->pluck('id');

        return $this->shareEvenly($total, $memberIds->all());
    }

    /** @return array<int, int> */
    private function shareEvenly(int $total, array $memberIds): array
    {
        if ($memberIds === []) {
            throw new DomainException('There is nobody to split this expense between.');
        }

        return Money::allocate($total, array_fill_keys($memberIds, 1));
    }
}
