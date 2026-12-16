<?php

namespace Modules\Trip\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Expense\Models\Expense;

class TripStop extends Model
{
    protected $fillable = [
        'trip_id', 'expense_id', 'name', 'place_type',
        'visit_date', 'visit_time', 'address', 'notes',
        'estimated_cost', 'sort_order',
    ];

    protected $casts = [
        'visit_date' => 'date',
        'estimated_cost' => 'decimal:2',
    ];

    /** Place types in display order: key => [label, icon]. */
    public const TYPES = [
        'hotel' => ['label' => 'Hotel / stay', 'icon' => 'bed-double'],
        'attraction' => ['label' => 'Attraction', 'icon' => 'mountain'],
        'restaurant' => ['label' => 'Food / dining', 'icon' => 'utensils'],
        'activity' => ['label' => 'Activity', 'icon' => 'target'],
        'transit' => ['label' => 'Transit', 'icon' => 'bus'],
        'other' => ['label' => 'Other', 'icon' => 'map-pin'],
    ];

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->place_type]['label'] ?? 'Other';
    }

    public function getTypeIconAttribute(): string
    {
        return self::TYPES[$this->place_type]['icon'] ?? 'map-pin';
    }

    /** "9:30 AM". MySQL returns HH:MM:SS, SQLite returns what was stored. */
    public function getTimeLabelAttribute(): ?string
    {
        return $this->visit_time ? Carbon::parse($this->visit_time)->format('g:i A') : null;
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class);
    }
}
