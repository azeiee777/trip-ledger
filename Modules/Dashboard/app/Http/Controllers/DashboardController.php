<?php

namespace Modules\Dashboard\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Modules\Core\Models\Category;
use Modules\Core\Services\SettlementEngine;
use Modules\Core\Support\LocalTime;
use Modules\Core\Support\Money;
use Modules\Dashboard\Support\Period;
use Modules\Expense\Models\Expense;
use Modules\Expense\Models\ExpenseSplit;
use Modules\Member\Services\PersonLedger;
use Modules\Settlement\Models\Settlement;
use Modules\Trip\Models\Trip;
use Modules\Trip\Models\TripMember;

class DashboardController extends Controller
{
    /** At most this many bars on the trend chart. */
    private const MAX_MONTHS = 12;

    public function __construct(private SettlementEngine $engine, private PersonLedger $people) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $period = Period::fromRequest($request);

        $trips = Trip::visibleTo($user)->get(['id', 'user_id', 'name', 'destination', 'trip_type', 'status', 'start_date', 'end_date', 'total_spend', 'member_count']);
        $memberIds = TripMember::where('user_id', $user->id)
            ->where('invite_status', 'accepted')
            ->whereIn('trip_id', $trips->pluck('id'))
            ->pluck('id');

        $spend = fn () => $period->apply(Expense::countable()->whereIn('trip_id', $trips->pluck('id')));
        $shares = fn () => ExpenseSplit::whereIn('trip_member_id', $memberIds)
            ->where('is_excluded', false)
            ->whereHas('expense', fn ($q) => $period->apply($q->countable()));

        $nets = collect($this->engine->positions($memberIds))->pluck('net');

        $spendByTrip = $spend()->groupBy('trip_id')->selectRaw('trip_id, SUM(amount) as total')->pluck('total', 'trip_id');

        return view('dashboard::index', [
            'period' => $period,
            'tripCounts' => [
                'total' => $trips->count(),
                'active' => $trips->whereNotIn('status', Trip::CLOSED_STATUSES)->count(),
                'completed' => $trips->where('status', 'completed')->count(),
                'organised' => $trips->where('user_id', $user->id)->count(),
            ],
            'groupSpend' => (float) $spendByTrip->sum(),
            'myShare' => (float) $shares()->sum('share_amount'),
            'myPaid' => (float) $spend()->whereIn('paid_by_member_id', $memberIds)->sum('amount'),
            'owedToYou' => Money::fromMinor((int) $nets->filter(fn ($n) => $n > 0)->sum()),
            'youOwe' => Money::fromMinor((int) -$nets->filter(fn ($n) => $n < 0)->sum()),
            'trend' => $this->trend($period, $spend(), $shares()),
            'topTrips' => $trips->filter(fn ($t) => isset($spendByTrip[$t->id]))
                ->map(fn ($t) => (object) ['trip' => $t, 'spend' => (float) $spendByTrip[$t->id]])
                ->sortByDesc('spend')->take(5)->values(),
            'categories' => $this->categories($spend()),
            'activeTrips' => $trips->whereNotIn('status', Trip::CLOSED_STATUSES)
                ->sortBy(fn ($t) => [$t->status === 'ongoing' ? 0 : 1, $t->start_date?->timestamp ?? PHP_INT_MAX])
                ->take(4)->values()->load('activeMembers.user'),
            'recentExpenses' => $period->apply(Expense::visibleTo($user))
                ->with(['trip', 'category', 'paidByMember.user'])
                ->latest('expense_date')->latest('id')->take(7)->get(),
            'approvals' => Expense::whereIn('trip_id', $trips->where('user_id', $user->id)->pluck('id'))
                ->where('approval_status', 'pending_approval')
                ->with(['trip', 'createdBy'])->oldest()->take(4)->get(),
            'invitations' => TripMember::awaitingReplyFrom($user)->with('trip.owner')->latest()->get(),
            'partners' => $this->partners($user, $trips->pluck('id')),
            'dues' => $this->dues($user),
        ]);
    }

    /**
     * Group spend next to the user's own share: daily for up to a month and a
     * half, monthly beyond that. Both queries return one row per date, so the
     * grouping works the same on MySQL and SQLite.
     */
    private function trend(Period $period, $spend, $shares): array
    {
        $byDate = $spend->groupBy('expense_date')->selectRaw('expense_date, SUM(amount) as total')->pluck('total', 'expense_date');

        $shareByDate = $shares->join('expenses', 'expenses.id', '=', 'expense_splits.expense_id')
            ->groupBy('expenses.expense_date')
            ->selectRaw('expenses.expense_date as day, SUM(expense_splits.share_amount) as total')
            ->pluck('total', 'day');

        $today = LocalTime::now()->startOfDay();
        $dates = $byDate->keys()->map(fn ($d) => substr((string) $d, 0, 10))->sort();

        $from = $period->from ?? ($dates->isNotEmpty() ? CarbonImmutable::parse($dates->first()) : $today);
        $to = $period->to ?? ($dates->isNotEmpty() ? CarbonImmutable::parse(max($dates->last(), $today->toDateString())) : $today);

        $daily = $period->key !== 'all' && $from->diffInDays($to) <= 45;

        if (! $daily) {
            $from = $from->startOfMonth();
            $months = (int) $from->diffInMonths($to->startOfMonth()) + 1;

            // "All time" shows at least half a year so a new account gets a readable axis
            if ($period->key === 'all' && $months < 6) {
                $from = $to->startOfMonth()->subMonthsNoOverflow(5);
            }
            if ($months > self::MAX_MONTHS) {
                $from = $to->startOfMonth()->subMonthsNoOverflow(self::MAX_MONTHS - 1);
            }
        }

        [$keyLength, $step] = $daily ? [10, '1 day'] : [7, '1 month'];
        $bucket = fn (Collection $rows) => $rows->groupBy(fn ($total, $date) => substr((string) $date, 0, $keyLength), true)->map->sum();

        [$groups, $mine] = [$bucket($byDate), $bucket($shareByDate)];
        $points = [];

        for ($cursor = $from->startOfDay(); $cursor->lte($to); $cursor = $cursor->add($step)) {
            $key = substr($cursor->toDateString(), 0, $keyLength);
            $points[] = [
                'label' => $daily ? $cursor->format('j') : $cursor->format('M'),
                'title' => $daily ? $cursor->format('D, j M Y') : $cursor->format('F Y'),
                'group' => round((float) ($groups[$key] ?? 0), 2),
                'mine' => round((float) ($mine[$key] ?? 0), 2),
            ];
        }

        return [
            'points' => $points,
            'unit' => $daily ? 'day' : 'month',
            'range' => $daily ? $period->label() : $from->format('M Y').' – '.$to->format('M Y'),
        ];
    }

    private function categories($spend): Collection
    {
        $totals = $spend->groupBy('category_id')->selectRaw('category_id, SUM(amount) as total')->pluck('total', 'category_id');
        $names = Category::whereIn('id', $totals->keys()->filter())->pluck('name', 'id');

        return $totals
            ->map(fn ($total, $id) => ['id' => $id ?: null, 'name' => $names[$id] ?? 'Uncategorised', 'total' => (float) $total])
            ->sortByDesc('total')
            ->values();
    }

    /** People the user travels with most often. */
    private function partners(User $user, Collection $tripIds): Collection
    {
        return TripMember::whereIn('trip_id', $tripIds)
            ->whereHas('person', fn ($q) => $q->others($user))
            ->groupBy('person_id')
            ->selectRaw('person_id, COUNT(DISTINCT trip_id) as trips')
            ->orderByDesc('trips')->orderBy('person_id')
            ->take(5)
            ->with('person')
            ->get();
    }

    /** What is open between the user and each person, largest first; positive when they owe the user. */
    private function dues(User $user): Collection
    {
        return $this->people->between($user)
            ->map(fn (Settlement $s) => (object) [
                'member' => $s->viewer_pays ? $s->receiver : $s->payer,
                'minor' => ($s->viewer_pays ? -1 : 1) * Money::toMinor($s->remaining_amount),
            ])
            ->groupBy('member.person_id')
            ->map(fn (Collection $rows) => (object) [
                'person_id' => $rows->first()->member->person_id,
                'name' => $rows->first()->member->display_name,
                'amount' => Money::fromMinor($rows->sum('minor')),
            ])
            ->filter(fn ($due) => $due->amount != 0)
            ->sortByDesc(fn ($due) => abs($due->amount))
            ->values();
    }
}
