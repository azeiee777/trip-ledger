<?php

namespace Modules\Settlement\Support;

use App\Models\User;
use Illuminate\Support\Collection;
use Modules\Core\Support\Money;
use Modules\Settlement\Models\Settlement;
use Modules\Trip\Models\Trip;

/** Plain-text messages for sharing a settle-up outside TripLedger. */
class ShareText
{
    /**
     * UPI IDs are personal details: the organiser sees everybody's and may pass
     * them on, everyone else can only share their own.
     *
     * @param  Collection<int, Settlement>  $settlements
     */
    public static function plan(Trip $trip, Collection $settlements, User $viewer): string
    {
        $open = $settlements->where('status', '!=', 'paid');
        $lines = $open->map(function (Settlement $s) use ($trip, $viewer) {
            $upi = $trip->isManagedBy($viewer) || $s->receiver->user_id === $viewer->id ? $s->receiver->payable_upi : null;

            return '• '.$s->payer->display_name.' pays '.$s->receiver->display_name.' '.Money::format($s->remaining_amount).($upi ? " (UPI: {$upi})" : '');
        });

        return collect([
            "*{$trip->name}*: who pays whom",
            '',
            ...$lines,
            '',
            ($settlements->count() - $open->count()).' of '.$settlements->count().' payments done.',
            'Pay and mark it paid here: '.route('trips.show', ['trip' => $trip, 'tab' => 'settlement']),
        ])->implode("\n");
    }

    public static function reminder(Settlement $s): string
    {
        return collect([
            "Hi {$s->payer->display_name}, a reminder from {$s->trip->name}: you owe {$s->receiver->display_name} ".Money::format($s->remaining_amount).'.',
            $s->receiver->payable_upi ? 'UPI: '.$s->receiver->payable_upi : null,
            'Details, and to mark it paid: '.route('trips.show', ['trip' => $s->trip_id, 'tab' => 'settlement']),
        ])->filter()->implode("\n");
    }
}
