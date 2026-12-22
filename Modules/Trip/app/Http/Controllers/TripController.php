<?php

namespace Modules\Trip\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Core\Models\Category;
use Modules\Core\Models\TripAuditLog;
use Modules\Core\Services\AuditLogService;
use Modules\Core\Services\SettlementEngine;
use Modules\Core\Support\Money;
use Modules\Expense\Support\ExpenseFilters;
use Modules\Member\Models\Person;
use Modules\Member\Services\TripInviter;
use Modules\Trip\Http\Requests\TripRequest;
use Modules\Trip\Models\Trip;
use Modules\Trip\Models\TripMember;
use Modules\Trip\Services\SampleTrip;

class TripController extends Controller
{
    /** Sortable columns on the trips list. */
    private const SORTS = ['recent' => 'Newest first', 'start' => 'Start date', 'name' => 'Name', 'spend' => 'Highest spend'];

    private const TABS = ['overview', 'expenses', 'itinerary', 'members', 'settlement', 'activity'];

    public function __construct(
        private SettlementEngine $engine,
        private AuditLogService $auditLog,
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();

        $search = is_string($request->query('q')) ? mb_substr(trim($request->query('q')), 0, 100) : '';
        $status = in_array($request->query('status'), [...array_keys(Trip::STATUSES), 'active'], true) ? $request->query('status') : null;
        $type = is_string($request->query('type')) && array_key_exists($request->query('type'), Trip::TYPES) ? $request->query('type') : null;
        $sort = is_string($request->query('sort')) && array_key_exists($request->query('sort'), self::SORTS) ? $request->query('sort') : 'recent';

        $trips = Trip::visibleTo($user)
            ->when($search !== '', function ($q) use ($search) {
                $term = '%'.addcslashes($search, '%_\\').'%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('destination', 'like', $term));
            })
            ->when($status === 'active', fn ($q) => $q->whereNotIn('status', Trip::CLOSED_STATUSES))
            ->when($status && $status !== 'active', fn ($q) => $q->where('status', $status))
            ->when($type, fn ($q) => $q->where('trip_type', $type))
            ->when($sort === 'recent', fn ($q) => $q->latest()->latest('id'))
            ->when($sort === 'start', fn ($q) => $q->orderByRaw('start_date IS NULL')->orderByDesc('start_date'))
            ->when($sort === 'name', fn ($q) => $q->orderBy('name'))
            ->when($sort === 'spend', fn ($q) => $q->orderByDesc('total_spend'))
            ->with('activeMembers.user')
            ->paginate(12)
            ->withQueryString();

        $counts = Trip::visibleTo($user)->groupBy('status')->selectRaw('status, COUNT(*) as total')->pluck('total', 'status');

        return view('trip::index', [
            'trips' => $trips,
            'counts' => $counts,
            'balances' => $this->balancesFor($user, $trips->pluck('id')),
            'sorts' => self::SORTS,
            ...compact('search', 'status', 'type', 'sort'),
        ]);
    }

    public function create(Request $request)
    {
        $user = $request->user();
        $trip = new Trip(['trip_type' => 'road_trip', 'status' => 'upcoming']);
        $people = Person::visibleTo($user)->others($user)->orderBy('name')->get();

        // "Plan again": start from an earlier trip, with the same people
        $from = $request->integer('from') ? Trip::visibleTo($user)->find($request->integer('from')) : null;
        $picked = [];

        if ($from) {
            $trip->fill(['trip_type' => $from->trip_type, 'destination' => $from->destination, 'budget' => $from->budget]);
            $picked = $from->members()->where('is_active', true)->whereNotNull('person_id')->pluck('person_id')
                ->intersect($people->pluck('id'))->values()->all();
        }

        return view('trip::create', ['trip' => $trip, 'people' => $people, 'from' => $from, 'picked' => $picked]);
    }

    public function store(TripRequest $request, TripInviter $inviter)
    {
        $user = $request->user();

        [$trip, $members] = DB::transaction(function () use ($request, $user, $inviter) {
            $trip = Trip::create([...$request->tripData(), 'user_id' => $user->id]);

            // Creator is always admin with accepted status
            $trip->members()->create([
                'user_id' => $user->id,
                'role' => 'admin',
                'invite_status' => 'accepted',
                'is_active' => true,
                'joined_at' => now(),
            ]);

            $this->auditLog->log($trip->id, $user->id, 'trip_created');
            $members = $request->addTo($trip, $inviter);

            return [$trip, $members];
        });

        if ($request->boolean('invite')) {
            // Several emails take seconds on shared hosting, so send them once
            // the new trip is already on screen
            defer(fn () => $members->where('invite_status', 'pending')->each(fn (TripMember $member) => $inviter->invite($trip, $member)));
        }

        return redirect()->route('trips.show', $trip)->with('success', "{$trip->name} created.");
    }

    /** The trip workspace. Each tab is its own request and loads only its own data. */
    public function show(Request $request, Trip $trip)
    {
        $this->authorize('view', $trip);

        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'overview';

        $shared = [
            'trip' => $trip,
            'tab' => $tab,
            'isAdmin' => $trip->isManagedBy($request->user()),
            'currentMember' => $trip->membershipOf($request->user()),
            'canAddExpense' => $request->user()->can('addExpense', $trip),
            'pendingCount' => $trip->expenses()->visibleTo($request->user())->where('approval_status', 'pending_approval')->count(),
        ];

        // The "Add expense" drawer is reachable from every tab
        if ($shared['canAddExpense']) {
            $shared += [
                'categories' => Category::orderBy('name')->get(),
                'formMembers' => $trip->activeMembers()->with('user')->orderBy('id')->get(),
                'carGroups' => $trip->carGroups()->get(),
            ];
        }

        $data = match ($tab) {
            'overview' => $this->overviewData($request, $trip),
            'expenses' => $this->expensesData($request, $trip),
            'itinerary' => $this->itineraryData($trip),
            'members' => $this->membersData($request, $trip),
            'settlement' => $this->settlementData($trip),
            'activity' => $this->activityData($request, $trip),
        };

        return view('trip::show', [...$shared, ...$data]);
    }

    public function edit(Trip $trip)
    {
        $this->authorize('update', $trip);

        return view('trip::edit', compact('trip'));
    }

    public function update(TripRequest $request, Trip $trip)
    {
        $trip->update($request->tripData());

        if ($trip->wasChanged()) {
            $this->auditLog->log($trip->id, $request->user()->id, 'trip_updated');
        }

        return redirect()->route('trips.show', $trip)->with('success', 'Trip updated.');
    }

    public function destroy(Trip $trip, SampleTrip $samples)
    {
        $this->authorize('delete', $trip);
        $trip->delete();

        if ($trip->is_sample) {
            $samples->cleanUp($trip);
        }

        return redirect()->route('trips.index')->with('success', "{$trip->name} deleted.");
    }

    /** One sample trip per account, to try everything out. */
    public function sample(Request $request, SampleTrip $samples)
    {
        $user = $request->user();
        $existing = Trip::where('user_id', $user->id)->where('is_sample', true)->first();
        $trip = $existing ?? $samples->createFor($user);

        return redirect()->route('trips.show', $trip)->with('success', $existing
            ? 'Here is your sample trip.'
            : 'Your sample trip is ready. Change anything you like, and delete it when you are done.');
    }

    public function joinViaInvite(Request $request, Trip $trip, string $token)
    {
        abort_unless($trip->invite_token && hash_equals($trip->invite_token, $token), 403, 'This invite link is no longer valid. Ask the trip organiser for a new one.');

        $user = $request->user();

        if ($trip->membershipOf($user)) {
            return redirect()->route('trips.show', $trip)->with('success', 'You are already on this trip.');
        }

        // Reuse an existing invite or earlier membership instead of adding the same
        // person twice. The link itself is proof enough, even if their code expired.
        $member = $trip->members()
            ->where(fn ($q) => $q->where('user_id', $user->id)->orWhere('invite_email', $user->email))
            ->first() ?? $trip->members()->make(['role' => 'member']);

        $member->fill([
            'user_id' => $user->id,
            'invite_status' => 'accepted',
            'invite_accepted_at' => now(),
            'invite_otp' => null,
            'is_active' => true,
            'joined_at' => $member->joined_at ?? now(),
        ])->save();

        $trip->refreshTotals();
        $this->auditLog->log($trip->id, $user->id, 'member_joined');

        return redirect()->route('trips.show', $trip)->with('success', "You joined {$trip->name}.");
    }

    public function guestShow(Request $request, Trip $trip)
    {
        // Only the session set after a correct invite code counts. A member ID in
        // the address would let anyone read any trip.
        $member = $trip->members()
            ->whereKey($request->session()->get("trip_guest_{$trip->id}"))
            ->where('invite_status', 'accepted')
            ->with('user')
            ->first();

        if (! $member) {
            return redirect()->route('trips.otp.show', $trip)
                ->with('status', 'Enter your invite code to open this trip.');
        }

        $expenses = $trip->expenses()->countable()
            ->with(['category', 'paidByMember.user'])
            ->latest('expense_date')->latest('id')
            ->get();

        return view('trip::guest-show', [
            'trip' => $trip,
            'member' => $member,
            'expenses' => $expenses,
            'ledger' => $this->engine->ledger($trip),
            'settlements' => $this->settlementsOf($trip),
        ]);
    }

    private function overviewData(Request $request, Trip $trip): array
    {
        $ledger = $this->engine->ledger($trip);

        return [
            'ledger' => $ledger,
            'expenseCount' => $trip->expenses()->countable()->count(),
            'categorySpend' => $this->categorySpend($trip),
            'recentExpenses' => $trip->expenses()->visibleTo($request->user())
                ->with(['category', 'paidByMember.user'])
                ->latest('expense_date')->latest('id')
                ->take(5)->get(),
            'hasPlan' => $trip->settlements()->exists(),
        ];
    }

    private function expensesData(Request $request, Trip $trip): array
    {
        $filters = new ExpenseFilters($request);
        $matching = fn () => $filters->apply($trip->expenses()->visibleTo($request->user())->getQuery(), $request->user());

        return [
            'filters' => $filters,
            'matchingTotal' => $matching()->countable()->sum('amount'),
            'allMembers' => $trip->members()->with('user')->orderBy('id')->get(),
            'categories' => Category::orderBy('name')->get(),
            'expenses' => $filters->order($matching())
                ->with(['trip', 'category', 'paidByMember.user', 'splits.member.user', 'carGroup', 'createdBy', 'comments.user'])
                ->paginate(config('ledger.per_page'))
                ->withQueryString(),
        ];
    }

    private function itineraryData(Trip $trip): array
    {
        return [
            'stops' => $trip->stops()->with('expense')->get(),
            'linkableExpenses' => $trip->expenses()->countable()->latest('expense_date')->get(['id', 'title', 'amount']),
        ];
    }

    private function membersData(Request $request, Trip $trip): array
    {
        $members = $trip->members()->with('user')
            ->orderByRaw("CASE WHEN role = 'admin' THEN 0 ELSE 1 END")
            ->orderBy('id')->get();

        return [
            'members' => $members,
            'positions' => $this->engine->positions($members->pluck('id')),
            'people' => $trip->isManagedBy($request->user())
                ? Person::visibleTo($request->user())->others($request->user())
                    ->whereNotIn('id', $members->pluck('person_id')->filter())->orderBy('name')->get()
                : collect(),
            'groups' => $trip->carGroups()->get()->map(fn ($group) => (object) [
                'model' => $group,
                'members' => $members->whereIn('id', $group->member_ids ?? [])->values(),
            ]),
        ];
    }

    private function settlementData(Trip $trip): array
    {
        return [
            'ledger' => $this->engine->ledger($trip),
            'settlements' => $this->settlementsOf($trip),
            'unbalanced' => $this->engine->unbalancedExpenses($trip),
            'outdated' => $this->engine->outdatedPlans([$trip->id])->isNotEmpty(),
        ];
    }

    private function activityData(Request $request, Trip $trip): array
    {
        return [
            'logs' => TripAuditLog::visibleTo($request->user())
                ->where('trip_id', $trip->id)
                ->with(['user', 'trip'])
                ->latest('created_at')->latest('id')
                ->paginate(30)->withQueryString(),
        ];
    }

    private function settlementsOf(Trip $trip)
    {
        return $trip->settlements()
            ->with(['trip', 'payer.user', 'payer.person', 'receiver.user'])
            ->orderByDesc('settled_at')->orderBy('id')
            ->get();
    }

    private function categorySpend(Trip $trip)
    {
        $totals = $trip->expenses()->countable()
            ->groupBy('category_id')
            ->selectRaw('category_id, SUM(amount) as total')
            ->pluck('total', 'category_id');

        $names = Category::whereIn('id', $totals->keys()->filter())->pluck('name', 'id');

        return $totals
            ->map(fn ($total, $id) => ['id' => $id ?: null, 'name' => $names[$id] ?? 'Uncategorised', 'total' => Money::fromMinor(Money::toMinor($total))])
            ->sortByDesc('total')
            ->values();
    }

    /** The user's own net balance on each of the given trips. */
    private function balancesFor($user, $tripIds): array
    {
        $memberships = TripMember::where('user_id', $user->id)
            ->where('invite_status', 'accepted')
            ->whereIn('trip_id', $tripIds)
            ->pluck('trip_id', 'id');

        $positions = $this->engine->positions($memberships->keys());

        return $memberships->mapWithKeys(fn ($tripId, $memberId) => [$tripId => Money::fromMinor($positions[$memberId]['net'])])->all();
    }
}
