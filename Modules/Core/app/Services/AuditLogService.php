<?php

namespace Modules\Core\Services;

use Modules\Core\Models\TripAuditLog;

class AuditLogService
{
    /**
     * Record something that happened on a trip. Entries show up in the activity
     * feed, so $newValue / $oldValue should hold plain attributes, never relations.
     */
    public function log(int $tripId, ?int $userId, string $action, ?array $oldValue = null, ?array $newValue = null): void
    {
        // Guests without an account have nobody to attribute the entry to
        if ($userId === null) {
            return;
        }

        TripAuditLog::create([
            'trip_id' => $tripId,
            'user_id' => $userId,
            'action' => $action,
            'old_value' => $oldValue,
            'new_value' => $newValue,
            // Set here instead of by the database, whose clock may be in another timezone
            'created_at' => now(),
        ]);
    }
}
