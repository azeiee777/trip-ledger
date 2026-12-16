<?php

namespace Modules\Core\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Trip\Models\Trip;

class TripAuditLog extends Model
{
    public $timestamps = false;

    protected $table = 'trip_audit_log';

    protected $fillable = ['trip_id', 'user_id', 'action', 'old_value', 'new_value', 'created_at'];

    protected $casts = [
        'old_value' => 'array',
        'new_value' => 'array',
        'created_at' => 'datetime',
    ];

    /**
     * Entries the user may read. Anything about a personal expense stays between
     * the person who recorded it and the trip owner.
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->whereHas('trip', fn ($t) => $t->visibleTo($user))
            ->where(fn ($q) => $q
                ->where('user_id', $user->id)
                ->orWhereHas('trip', fn ($t) => $t->where('user_id', $user->id))
                ->orWhere(fn ($w) => $w
                    ->where(fn ($n) => $n->whereNull('new_value->split_type')->orWhere('new_value->split_type', '!=', 'personal'))
                    ->where(fn ($o) => $o->whereNull('old_value->split_type')->orWhere('old_value->split_type', '!=', 'personal'))));
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
