<?php

namespace Modules\Dashboard\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Core\Support\Money;
use Modules\Expense\Models\Expense;
use Modules\Member\Models\Person;
use Modules\Trip\Models\Trip;

/** Quick search across what the user can open: trips, people and expenses. */
class SearchController extends Controller
{
    private const PER_GROUP = 6;

    public function __invoke(Request $request): JsonResponse
    {
        $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $user = $request->user();
        $q = trim((string) $request->query('q'));

        if (mb_strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        // % and _ typed by the user are letters, not wildcards
        $like = '%'.addcslashes($q, '%_\\').'%';

        $trips = Trip::visibleTo($user)
            ->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('destination', 'like', $like))
            ->orderByDesc('start_date')->limit(self::PER_GROUP)
            ->get(['id', 'name', 'destination', 'start_date', 'trip_type'])
            ->map(fn (Trip $t) => [
                'group' => 'Trips', 'icon' => 'map', 'title' => $t->name,
                'subtitle' => collect([$t->destination, $t->start_date?->format('M Y')])->filter()->implode(' · '),
                'url' => route('trips.show', $t),
            ]);

        $people = Person::visibleTo($user)
            // A city is a personal detail, with the same audience as a phone number
            ->where(fn ($w) => $w->where('name', 'like', $like)->orWhere(fn ($c) => $c
                ->where('city', 'like', $like)
                ->where(fn ($mine) => $mine
                    ->where('created_by', $user->id)
                    ->orWhere('user_id', $user->id)
                    ->orWhereHas('memberships', fn ($m) => $m->whereHas('trip', fn ($t) => $t->where('user_id', $user->id))))))
            ->orderBy('name')->limit(self::PER_GROUP)
            ->get(['id', 'name', 'city', 'user_id', 'created_by'])
            ->map(fn (Person $p) => [
                'group' => 'People', 'icon' => 'user-round', 'title' => $p->name,
                'subtitle' => $p->user_id === $user->id ? 'You' : ($p->city && $user->can('viewDetails', $p) ? $p->city : ''),
                'url' => route('people.show', $p),
            ]);

        $expenses = Expense::visibleTo($user)
            ->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('note', 'like', $like))
            ->with('trip:id,name')
            ->orderByDesc('expense_date')->orderByDesc('id')->limit(self::PER_GROUP)
            ->get(['id', 'trip_id', 'title', 'amount', 'expense_date'])
            ->map(fn (Expense $e) => [
                'group' => 'Expenses', 'icon' => 'receipt-text', 'title' => $e->title,
                'subtitle' => $e->trip->name.' · '.Money::format($e->amount).' · '.$e->expense_date->format('j M Y'),
                'url' => route('trips.show', ['trip' => $e->trip_id, 'tab' => 'expenses', 'q' => $e->title]),
            ]);

        return response()->json(['results' => $trips->concat($people)->concat($expenses)->values()]);
    }
}
