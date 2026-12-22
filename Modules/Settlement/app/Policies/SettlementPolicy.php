<?php

namespace Modules\Settlement\Policies;

use App\Models\User;
use Modules\Settlement\Models\Settlement;

class SettlementPolicy
{
    /** Either side of the payment, or the trip organiser, can record it. */
    public function pay(User $user, Settlement $settlement): bool
    {
        $trip = $settlement->trip;

        if (! $trip) {
            return false;
        }

        return $trip->isManagedBy($user)
            || ($settlement->payer?->user_id === $user->id && $settlement->payer->hasAccepted())
            || ($settlement->receiver?->user_id === $user->id && $settlement->receiver->hasAccepted());
    }

    /** Reversing a recorded payment is reserved for the trip organiser. */
    public function reopen(User $user, Settlement $settlement): bool
    {
        return $settlement->trip?->isManagedBy($user) ?? false;
    }

    /** The person waiting for the money, or the organiser, can nudge the payer. */
    public function remind(User $user, Settlement $settlement): bool
    {
        $trip = $settlement->trip;

        if (! $trip || $settlement->status === 'paid' || $settlement->payer?->user_id === $user->id) {
            return false;
        }

        return $trip->isManagedBy($user)
            || ($settlement->receiver?->user_id === $user->id && $settlement->receiver->hasAccepted());
    }
}
