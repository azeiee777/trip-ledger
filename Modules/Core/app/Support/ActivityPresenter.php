<?php

namespace Modules\Core\Support;

use Modules\Core\Models\TripAuditLog;

/** Turns an audit log entry into a sentence for the activity feed. */
final class ActivityPresenter
{
    /** action => [icon, sentence]; {title}, {name}, … come from the logged values. */
    private const ACTIONS = [
        'trip_created' => ['map', 'created the trip'],
        'trip_updated' => ['pencil', 'updated the trip details'],
        'member_added' => ['user-plus', 'added {name}'],
        'member_invited' => ['send', 'invited {name}'],
        'member_joined' => ['user-plus', 'joined the trip'],
        'member_declined' => ['x', 'declined the invite'],
        'member_removed' => ['trash-2', 'removed {name}'],
        'member_activated' => ['check', 'activated {name}'],
        'member_deactivated' => ['user-round', 'deactivated {name}'],
        'invite_link_reset' => ['link', 'reset the invite link'],
        'car_group_created' => ['car', 'created the car group {name}'],
        'car_group_removed' => ['car', 'removed the car group {name}'],
        'stop_added' => ['map-pin', 'added {name} to the itinerary'],
        'stop_updated' => ['map-pin', 'updated {name} on the itinerary'],
        'stop_removed' => ['map-pin', 'removed {name} from the itinerary'],
        'expense_created' => ['receipt-text', 'added {title}'],
        'expense_updated' => ['pencil', 'edited {title}'],
        'expense_deleted' => ['trash-2', 'deleted {title}'],
        'expense_approved' => ['circle-check', 'approved {title}'],
        'expense_rejected' => ['circle-alert', 'rejected {title}'],
        'settlements_calculated' => ['scale', 'worked out who pays whom'],
        'payment_recorded' => ['banknote', 'recorded a payment from {payer} to {receiver}'],
        'payment_reversed' => ['undo-2', 'reversed the payment from {payer} to {receiver}'],
        'payment_reminded' => ['bell', 'reminded {payer} to pay {receiver}'],
        'comment_added' => ['message-circle', 'commented on {title}'],
    ];

    /**
     * @return array{icon: string, text: string, amount: ?string}
     */
    public static function present(TripAuditLog $log): array
    {
        [$icon, $sentence] = self::ACTIONS[$log->action] ?? ['activity', str_replace('_', ' ', $log->action)];
        $values = ($log->new_value ?? []) + ($log->old_value ?? []);

        $text = preg_replace_callback(
            '/\{(\w+)\}/',
            fn ($m) => is_scalar($values[$m[1]] ?? null) ? (string) $values[$m[1]] : 'an item',
            $sentence,
        );

        $amount = $values['amount'] ?? null;

        return [
            'icon' => $icon,
            'text' => $text,
            'amount' => is_numeric($amount) ? Money::format($amount) : null,
        ];
    }
}
