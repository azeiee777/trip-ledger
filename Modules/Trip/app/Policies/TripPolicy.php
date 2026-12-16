<?php

namespace Modules\Trip\Policies;

use App\Models\User;
use Modules\Trip\Models\Trip;

class TripPolicy
{
    public function view(User $user, Trip $trip): bool
    {
        return $trip->isManagedBy($user) || $trip->membershipOf($user) !== null;
    }

    public function update(User $user, Trip $trip): bool
    {
        return $trip->isManagedBy($user);
    }

    public function delete(User $user, Trip $trip): bool
    {
        return $trip->isManagedBy($user);
    }

    public function addExpense(User $user, Trip $trip): bool
    {
        $member = $trip->membershipOf($user);

        if (! $member?->is_active) {
            return false;
        }

        // The organiser can always add expenses (including post-trip accounting
        // on completed trips); regular members cannot once the trip is closed.
        return $trip->isManagedBy($user) || ! $trip->isClosed();
    }
}
