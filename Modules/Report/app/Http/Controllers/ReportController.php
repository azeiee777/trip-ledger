<?php

namespace Modules\Report\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Core\Services\SettlementEngine;
use Modules\Core\Support\Money;
use Modules\Dashboard\Support\Period;
use Modules\Expense\Models\Expense;
use Modules\Expense\Models\ExpenseSplit;
use Modules\Trip\Models\Trip;
use Modules\Trip\Models\TripMember;

class ReportController extends Controller
{
    public function __construct(private SettlementEngine $engine) {}

    /** Financial summary: one row per trip, plus totals. */
    public function index(Request $request)
    {
        $user = $request->user();
        $period = Period::fromRequest($request);

        $trips = Trip::visibleTo($user)->orderByRaw('start_date IS NULL')->orderByDesc('start_date')->orderByDesc('id')->get();

        // trip ID by the user's member ID
        $memberships = TripMember::where('user_id', $user->id)
            ->where('invite_status', 'accepted')
            ->whereIn('trip_id', $trips->pluck('id'))
            ->pluck('trip_id', 'id');

        $spend = fn () => $period->apply(Expense::countable()->whereIn('trip_id', $trips->pluck('id')));

        $groupByTrip = $spend()->groupBy('trip_id')->selectRaw('trip_id, SUM(amount) as total, COUNT(*) as entries')->get()->keyBy('trip_id');
        $paidByMember = $spend()->whereIn('paid_by_member_id', $memberships->keys())
            ->groupBy('paid_by_member_id')->selectRaw('paid_by_member_id, SUM(amount) as total')->pluck('total', 'paid_by_member_id');
        $shareByMember = ExpenseSplit::whereIn('trip_member_id', $memberships->keys())
            ->where('is_excluded', false)
            ->whereHas('expense', fn ($q) => $period->apply($q->countable()))
            ->groupBy('trip_member_id')->selectRaw('trip_member_id, SUM(share_amount) as total')->pluck('total', 'trip_member_id');
        $positions = $this->engine->positions($memberships->keys());
        $memberOf = $memberships->flip();

        $rows = $trips->map(function (Trip $trip) use ($groupByTrip, $paidByMember, $shareByMember, $positions, $memberOf) {
            $memberId = $memberOf[$trip->id] ?? null;

            return (object) [
                'trip' => $trip,
                'entries' => (int) ($groupByTrip[$trip->id]->entries ?? 0),
                'group' => (float) ($groupByTrip[$trip->id]->total ?? 0),
                'share' => (float) ($shareByMember[$memberId] ?? 0),
                'paid' => (float) ($paidByMember[$memberId] ?? 0),
                'net' => Money::fromMinor($positions[$memberId]['net'] ?? 0),
            ];
        });

        // A period narrows the report to trips that had spending in it
        if ($period->key !== 'all') {
            $rows = $rows->filter(fn ($row) => $row->entries > 0)->values();
        }

        return view('report::index', [
            'period' => $period,
            'rows' => $rows,
            'totals' => (object) [
                'entries' => $rows->sum('entries'),
                'group' => $rows->sum('group'),
                'share' => $rows->sum('share'),
                'paid' => $rows->sum('paid'),
                'net' => $rows->sum('net'),
            ],
            'types' => $rows->groupBy(fn ($row) => $row->trip->trip_type)
                ->map(fn ($group, $type) => (object) [
                    'label' => Trip::TYPES[$type]['label'] ?? $type,
                    'icon' => Trip::TYPES[$type]['icon'] ?? 'map',
                    'trips' => $group->count(),
                    'spend' => $group->sum('group'),
                ])->sortByDesc('spend')->values(),
        ]);
    }

    /** Full breakdown of a single trip. */
    public function show(Request $request, Trip $trip)
    {
        $this->authorize('view', $trip);

        $expenses = $trip->expenses()->countable()
            ->with(['category', 'paidByMember.user', 'splits.member.user', 'carGroup'])
            ->orderBy('expense_date')->orderBy('id')
            ->get();

        return view('report::show', [
            'trip' => $trip,
            'expenses' => $expenses,
            'ledger' => $this->engine->ledger($trip),
            'settlements' => $trip->settlements()->with(['trip', 'payer.user', 'receiver.user'])->orderByDesc('settled_at')->orderBy('id')->get(),
            'categories' => $expenses->groupBy(fn ($e) => $e->category?->name ?? 'Uncategorised')
                ->map(fn ($group, $name) => ['name' => $name, 'total' => (float) $group->sum('amount'), 'count' => $group->count()])
                ->sortByDesc('total')->values(),
            'days' => $expenses->groupBy(fn ($e) => $e->expense_date->toDateString())
                ->map(fn ($group) => ['date' => $group->first()->expense_date, 'total' => (float) $group->sum('amount'), 'count' => $group->count()])
                ->values(),
            'isAdmin' => $trip->isManagedBy($request->user()),
            'pendingCount' => $trip->expenses()->visibleTo($request->user())->where('approval_status', 'pending_approval')->count(),
        ]);
    }
}
