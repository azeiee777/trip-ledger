<?php

namespace Modules\Core\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Core\Support\Money;
use Modules\Expense\Models\Expense;
use Modules\Expense\Models\ExpenseSplit;
use Modules\Settlement\Models\Settlement;
use Modules\Trip\Models\Trip;
use Modules\Trip\Models\TripMember;

class SettlementEngine
{
    /**
     * Where each member stands, in paise.
     *
     *   net = paid − share + sent − received
     *
     * A positive net means the group still owes them money, a negative net
     * means they still owe the group. Payments already recorded against a
     * settlement are part of the sum, so nobody is asked to pay twice.
     *
     * @param  iterable<int>  $memberIds
     * @return array<int, array{paid: int, share: int, sent: int, received: int, net: int}>
     */
    public function positions(iterable $memberIds): array
    {
        $ids = collect($memberIds)->values();

        if ($ids->isEmpty()) {
            return [];
        }

        $paid = Expense::countable()
            ->whereIn('paid_by_member_id', $ids)
            ->groupBy('paid_by_member_id')
            ->selectRaw('paid_by_member_id, SUM(amount) as total')
            ->pluck('total', 'paid_by_member_id');

        $share = ExpenseSplit::whereIn('trip_member_id', $ids)
            ->where('is_excluded', false)
            ->whereHas('expense', fn ($q) => $q->countable())
            ->groupBy('trip_member_id')
            ->selectRaw('trip_member_id, SUM(share_amount) as total')
            ->pluck('total', 'trip_member_id');

        $sent = Settlement::whereIn('payer_member_id', $ids)
            ->groupBy('payer_member_id')
            ->selectRaw('payer_member_id, SUM(paid_amount) as total')
            ->pluck('total', 'payer_member_id');

        $received = Settlement::whereIn('receiver_member_id', $ids)
            ->groupBy('receiver_member_id')
            ->selectRaw('receiver_member_id, SUM(paid_amount) as total')
            ->pluck('total', 'receiver_member_id');

        return $ids->mapWithKeys(function ($id) use ($paid, $share, $sent, $received) {
            $row = [
                'paid' => Money::toMinor($paid[$id] ?? 0),
                'share' => Money::toMinor($share[$id] ?? 0),
                'sent' => Money::toMinor($sent[$id] ?? 0),
                'received' => Money::toMinor($received[$id] ?? 0),
            ];
            $row['net'] = $row['paid'] - $row['share'] + $row['sent'] - $row['received'];

            return [$id => $row];
        })->all();
    }

    /**
     * The trip ledger: one row per member, in rupees.
     *
     * Deactivated members stay on it while they have history — dropping them
     * would leave the remaining balances not adding up to zero.
     */
    public function ledger(Trip $trip): Collection
    {
        $members = $trip->members()->with('user')->orderBy('id')->get();
        $positions = $this->positions($members->pluck('id'));

        return $members
            ->filter(fn ($member) => $member->is_active || array_filter($positions[$member->id]))
            ->map(fn ($member) => (object) [
                'member' => $member,
                ...array_map(Money::fromMinor(...), $positions[$member->id]),
            ])
            ->keyBy(fn ($row) => $row->member->id);
    }

    /**
     * Outstanding balance per member.
     *
     * Positive balance  → member owes money
     * Negative balance  → others owe them
     *
     * @return array<int, float>
     */
    public function calculateBalances(Trip $trip): array
    {
        return $this->ledger($trip)->map(fn ($row) => 0.0 - $row->net)->all();
    }

    /**
     * Debt simplification (greedy algorithm).
     * Returns a short list of transactions that settles all debts.
     */
    public function simplifyDebts(array $balances): array
    {
        $creditors = [];
        $debtors = [];

        foreach ($balances as $memberId => $balance) {
            $minor = Money::toMinor($balance);

            if ($minor < 0) {
                $creditors[] = ['id' => $memberId, 'amount' => -$minor];
            } elseif ($minor > 0) {
                $debtors[] = ['id' => $memberId, 'amount' => $minor];
            }
        }

        // Largest first keeps the number of transactions low
        usort($creditors, fn ($a, $b) => $b['amount'] <=> $a['amount']);
        usort($debtors, fn ($a, $b) => $b['amount'] <=> $a['amount']);

        $transactions = [];
        $i = $j = 0;

        while ($i < count($debtors) && $j < count($creditors)) {
            $amount = min($debtors[$i]['amount'], $creditors[$j]['amount']);

            $transactions[] = [
                'payer_id' => $debtors[$i]['id'],
                'receiver_id' => $creditors[$j]['id'],
                'amount' => Money::fromMinor($amount),
            ];

            $debtors[$i]['amount'] -= $amount;
            $creditors[$j]['amount'] -= $amount;

            if ($debtors[$i]['amount'] === 0) {
                $i++;
            }
            if ($creditors[$j]['amount'] === 0) {
                $j++;
            }
        }

        return $transactions;
    }

    /**
     * Bring the stored settlement plan in line with the ledger.
     *
     * Recorded payments are never touched. What changes is only what is still
     * due: open rows are re-priced, new pairs are added, and rows with nothing
     * left to pay are closed (partial) or removed (never paid).
     */
    public function generateSettlements(Trip $trip): void
    {
        DB::transaction(function () use ($trip) {
            // Serialise concurrent recalculations of the same trip
            Trip::whereKey($trip->id)->lockForUpdate()->first();

            $due = $this->simplifyDebts($this->calculateBalances($trip));

            $open = Settlement::where('trip_id', $trip->id)
                ->whereIn('status', ['pending', 'partial'])
                ->orderByRaw("CASE WHEN status = 'partial' THEN 0 ELSE 1 END")
                ->orderBy('id')
                ->get();

            foreach ($due as $txn) {
                $key = $open->search(fn (Settlement $s) => $s->payer_member_id === $txn['payer_id']
                    && $s->receiver_member_id === $txn['receiver_id']);

                if ($key === false) {
                    Settlement::create([
                        'trip_id' => $trip->id,
                        'payer_member_id' => $txn['payer_id'],
                        'receiver_member_id' => $txn['receiver_id'],
                        'amount' => $txn['amount'],
                        'paid_amount' => 0,
                        'status' => 'pending',
                    ]);

                    continue;
                }

                $row = $open->pull($key);
                $row->update([
                    'amount' => Money::toDecimal(Money::toMinor($row->paid_amount) + Money::toMinor($txn['amount'])),
                ]);
            }

            foreach ($open as $stale) {
                if (Money::toMinor($stale->paid_amount) === 0) {
                    $stale->delete();

                    continue;
                }

                $stale->update([
                    'amount' => $stale->paid_amount,
                    'status' => 'paid',
                    'settled_at' => $stale->settled_at ?? now(),
                ]);
            }
        });
    }

    /**
     * Trips whose payment plan would not clear the balances if everyone paid it.
     *
     * Plans follow the ledger by themselves now. Plans stored before recorded
     * payments were part of the balance can still ask for too much, and need one
     * recalculation. Trips with incomplete splits are left out: no plan can clear
     * those, and unbalancedExpenses() reports them.
     *
     * @param  iterable<int>  $tripIds
     * @return Collection<int, int> trip IDs
     */
    public function outdatedPlans(iterable $tripIds): Collection
    {
        $plans = Settlement::whereIn('trip_id', collect($tripIds))->get()->groupBy('trip_id');

        if ($plans->isEmpty()) {
            return collect();
        }

        $tripOf = TripMember::whereIn('trip_id', $plans->keys())->pluck('trip_id', 'id');
        $nets = collect($this->positions($tripOf->keys()))->map(fn (array $row) => $row['net']);

        return $plans->filter(function (Collection $rows, int $tripId) use ($tripOf, $nets) {
            $left = $nets->filter(fn ($net, $memberId) => $tripOf[$memberId] === $tripId)->all();

            if (array_sum($left) !== 0) {
                return false;
            }

            foreach ($rows->where('status', '!=', 'paid') as $row) {
                $due = Money::toMinor($row->remaining_amount);
                $left[$row->payer_member_id] += $due;
                $left[$row->receiver_member_id] -= $due;
            }

            return array_filter($left) !== [];
        })->keys();
    }

    /** Keep an existing plan current after the ledger changed. */
    public function syncPlan(Trip $trip): void
    {
        if ($trip->settlements()->exists()) {
            $this->generateSettlements($trip);
        }
    }

    /**
     * Approved group expenses whose shares do not add up to their amount.
     * New expenses cannot get into this state; older ones may need re-saving.
     *
     * @return Collection<int, Expense>
     */
    public function unbalancedExpenses(Trip $trip): Collection
    {
        return $trip->expenses()
            ->countable()
            ->withSum(['splits as split_total' => fn ($q) => $q->where('is_excluded', false)], 'share_amount')
            ->get()
            ->filter(fn (Expense $e) => Money::toMinor($e->split_total) !== Money::toMinor($e->amount))
            ->values();
    }
}
