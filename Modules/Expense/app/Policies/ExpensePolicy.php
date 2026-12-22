<?php

namespace Modules\Expense\Policies;

use App\Models\User;
use Modules\Expense\Models\Expense;

class ExpensePolicy
{
    /** Edit or delete: the trip organiser, or the person who recorded it while the trip is open. */
    public function update(User $user, Expense $expense): bool
    {
        $trip = $expense->trip;

        if (! $trip) {
            return false;
        }

        if ($trip->isManagedBy($user)) {
            return true;
        }

        return $expense->created_by === $user->id
            && ! $trip->isClosed()
            && $trip->membershipOf($user) !== null;
    }

    public function delete(User $user, Expense $expense): bool
    {
        return $this->update($user, $expense);
    }

    public function review(User $user, Expense $expense): bool
    {
        return $expense->trip?->isManagedBy($user) ?? false;
    }

    /** Anyone on the trip who can see the expense can talk about it. */
    public function comment(User $user, Expense $expense): bool
    {
        $trip = $expense->trip;

        if (! $trip) {
            return false;
        }

        if ($trip->isManagedBy($user)) {
            return true;
        }

        // Personal expenses are visible only to whoever added them (and the organiser)
        if ($expense->split_type === 'personal' && $expense->created_by !== $user->id) {
            return false;
        }

        return $trip->membershipOf($user) !== null;
    }
}
