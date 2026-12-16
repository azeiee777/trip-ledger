<?php

namespace App\View\Composers;

use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Modules\Expense\Models\Expense;
use Modules\Trip\Models\Trip;

/** Data the sidebar and the "New" menu need on every signed-in page. */
class NavigationComposer
{
    public function compose(View $view): void
    {
        $user = Auth::user();

        // Unverified accounts see the shell on their profile but cannot open trips yet
        $ready = $user?->hasVerifiedEmail();

        $view->with([
            'navTrips' => $ready
                ? Trip::openForExpensesBy($user)
                    ->whereNotIn('status', Trip::CLOSED_STATUSES)
                    ->orderByRaw("CASE WHEN status = 'ongoing' THEN 0 ELSE 1 END")
                    ->latest('start_date')->latest('id')
                    ->take(5)->get(['id', 'user_id', 'name', 'status', 'trip_type'])
                : collect(),
            'navApprovals' => $ready
                ? Expense::where('approval_status', 'pending_approval')
                    ->whereHas('trip', fn ($q) => $q->where('user_id', $user->id))->count()
                : 0,
        ]);
    }
}
