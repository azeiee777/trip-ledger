<?php

namespace Modules\Member\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use LogicException;
use Modules\Core\Services\SettlementEngine;
use Modules\Core\Support\Money;
use Modules\Expense\Models\Expense;
use Modules\Member\Models\Person;
use Modules\Settlement\Models\Settlement;
use Modules\Trip\Models\TripMember;

/**
 * Every line behind one person's balance on a trip: the expenses they paid for
 * or share in, and the payments they made or received.
 *
 * The totals are added up from those lines and then compared with the trip
 * ledger. They have to agree, so an export can never tell a different story
 * from the screen. Amounts are in paise until they are handed to a view.
 */
class PersonStatement
{
    public function __construct(
        private SettlementEngine $engine,
        private PersonLedger $ledger,
    ) {}

    /** One person on one trip. */
    public function forMember(TripMember $member, User $viewer): object
    {
        $member->loadMissing(['user', 'trip']);
        $trip = $member->trip;

        $expenses = Expense::countable()
            ->where('trip_id', $trip->id)
            ->where(fn ($q) => $q
                ->where('paid_by_member_id', $member->id)
                ->orWhereHas('splits', fn ($s) => $s->where('trip_member_id', $member->id)->where('is_excluded', false)))
            ->with(['category', 'carGroup', 'paidByMember.user', 'splits' => fn ($s) => $s->where('trip_member_id', $member->id)])
            ->orderBy('expense_date')->orderBy('id')
            ->get()
            ->map(fn (Expense $expense) => (object) [
                'expense' => $expense,
                'paid' => $expense->paid_by_member_id === $member->id ? Money::toMinor($expense->amount) : 0,
                'share' => $expense->splits->where('is_excluded', false)->sum(fn ($split) => Money::toMinor($split->share_amount)),
            ]);

        $payments = Settlement::where('trip_id', $trip->id)
            ->where(fn ($q) => $q->where('payer_member_id', $member->id)->orWhere('receiver_member_id', $member->id))
            ->with(['payer.user', 'receiver.user'])
            ->orderBy('id')
            ->get();

        $made = $payments->filter(fn ($s) => Money::toMinor($s->paid_amount) > 0)
            ->map(fn (Settlement $s) => (object) [
                'settlement' => $s,
                'sent' => $s->payer_member_id === $member->id ? Money::toMinor($s->paid_amount) : 0,
                'received' => $s->receiver_member_id === $member->id ? Money::toMinor($s->paid_amount) : 0,
            ])
            ->values();

        $totals = [
            'paid' => $expenses->sum('paid'),
            'share' => $expenses->sum('share'),
            'sent' => $made->sum('sent'),
            'received' => $made->sum('received'),
        ];
        $totals['net'] = $totals['paid'] - $totals['share'] + $totals['sent'] - $totals['received'];

        $ledger = $this->engine->positions([$member->id])[$member->id];
        $agrees = $totals === array_intersect_key($ledger, $totals);

        if (! $agrees) {
            // Shown on the statement as well; this makes sure somebody looks into it
            report(new LogicException("The statement of trip member {$member->id} does not match the trip ledger."));
        }

        return (object) [
            'member' => $member,
            'trip' => $trip,
            'expenses' => $expenses,
            'payments' => $made,
            'open' => $payments->where('status', '!=', 'paid')->filter(fn ($s) => Money::toMinor($s->remaining_amount) > 0)->values(),
            // For their own records only: never shared, so never in the totals
            'personal' => Expense::visibleTo($viewer)
                ->where('trip_id', $trip->id)
                ->where('split_type', 'personal')
                ->where('paid_by_member_id', $member->id)
                ->with('category')
                ->orderBy('expense_date')->orderBy('id')
                ->get(),
            'waiting' => Expense::where('trip_id', $trip->id)
                ->where('approval_status', 'pending_approval')
                ->where('split_type', '!=', 'personal')
                ->where(fn ($q) => $q
                    ->where('paid_by_member_id', $member->id)
                    ->orWhereHas('splits', fn ($s) => $s->where('trip_member_id', $member->id)->where('is_excluded', false)))
                ->count(),
            'totals' => $totals,
            'agrees' => $agrees,
        ];
    }

    /** One person on every trip the viewer can open, newest trip first. */
    public function forPerson(Person $person, User $viewer): object
    {
        $account = $this->ledger->of($person, $viewer);
        $trips = $account->trips->map(fn ($row) => $this->forMember($row->member, $viewer));

        $totals = collect(['paid', 'share', 'sent', 'received', 'net'])
            ->mapWithKeys(fn ($key) => [$key => $trips->sum(fn ($trip) => $trip->totals[$key])])
            ->all();

        return (object) [
            'person' => $person,
            'trips' => $trips,
            'totals' => $totals,
            'agrees' => $trips->every->agrees,
            'due' => $account->due,
            'between' => Money::toMinor($account->between),
        ];
    }

    /**
     * Spreadsheet rows: one per expense, payment and personal expense, then a
     * total per trip. Amounts are plain numbers, so the columns add up.
     *
     * @param  Collection<int, object>  $trips  results of forMember()
     * @return iterable<array<int, string|null>>
     */
    public function rows(Collection $trips): iterable
    {
        yield ['Trip', 'Date', 'Type', 'Description', 'Category', 'Paid by', 'Expense amount', 'Share', 'Paid', 'Payment made', 'Payment received', 'Balance', 'Note'];

        $amount = fn (int $minor) => $minor === 0 ? '' : Money::toDecimal($minor);

        foreach ($trips as $trip) {
            $name = $trip->trip->name;

            foreach ($trip->expenses as $line) {
                $e = $line->expense;
                yield [$name, $e->expense_date->format('Y-m-d'), 'Expense', $e->title, $e->category?->name, $e->paidByMember?->display_name,
                    Money::toDecimal(Money::toMinor($e->amount)), $amount($line->share), $amount($line->paid), '', '', '', $e->note];
            }

            foreach ($trip->payments as $line) {
                $s = $line->settlement;
                $other = $line->sent ? $s->receiver : $s->payer;
                yield [$name, ($s->settled_at ?? $s->updated_at)?->format('Y-m-d'), $line->sent ? 'Payment made' : 'Payment received',
                    ($line->sent ? 'To ' : 'From ').$other->display_name, '', '', '', '', '', $amount($line->sent), $amount($line->received), '', $s->payment_note];
            }

            foreach ($trip->personal as $e) {
                yield [$name, $e->expense_date->format('Y-m-d'), 'Personal, not shared', $e->title, $e->category?->name, $trip->member->display_name,
                    Money::toDecimal(Money::toMinor($e->amount)), '', '', '', '', '', $e->note];
            }

            $t = $trip->totals;
            yield [$name, '', 'Total', 'Paid − share + payments made − payments received', '', '', '',
                Money::toDecimal($t['share']), Money::toDecimal($t['paid']), Money::toDecimal($t['sent']), Money::toDecimal($t['received']), Money::toDecimal($t['net']),
                $t['net'] > 0 ? 'Gets back' : ($t['net'] < 0 ? 'Owes' : 'Settled')];
        }
    }
}
