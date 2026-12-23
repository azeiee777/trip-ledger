<?php

namespace Modules\Trip\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Modules\Core\Models\TripAuditLog;
use Modules\Core\Support\LocalTime;
use Modules\Expense\Models\Expense;
use Modules\Settlement\Models\Settlement;

class Trip extends Model
{
    use HasFactory, SoftDeletes;

    /** Trip types in display order: key => [label, icon]. */
    public const TYPES = [
        'road_trip' => ['label' => 'Road trip', 'icon' => 'car'],
        'flight' => ['label' => 'Flight', 'icon' => 'plane'],
        'local' => ['label' => 'Local', 'icon' => 'building-2'],
        'international' => ['label' => 'International', 'icon' => 'globe'],
        'pilgrimage' => ['label' => 'Pilgrimage', 'icon' => 'landmark'],
        'family' => ['label' => 'Family', 'icon' => 'house'],
    ];

    /** Trip statuses in display order: key => [label, badge tone]. */
    public const STATUSES = [
        'upcoming' => ['label' => 'Upcoming', 'tone' => 'info'],
        'ongoing' => ['label' => 'Ongoing', 'tone' => 'success'],
        'completed' => ['label' => 'Completed', 'tone' => 'neutral'],
        'archived' => ['label' => 'Archived', 'tone' => 'neutral'],
    ];

    /** Regular members can no longer change expenses once a trip is closed. */
    public const CLOSED_STATUSES = ['completed', 'archived'];

    protected $fillable = [
        'user_id', 'name', 'destination', 'description',
        'trip_type', 'status', 'start_date', 'end_date', 'budget', 'is_sample',
        'cover_image', 'total_spend', 'member_count', 'invite_token',
    ];

    // The invite token grants access to the trip, so it must never be serialised.
    protected $hidden = ['invite_token'];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'total_spend' => 'decimal:2',
        'budget' => 'decimal:2',
        'is_sample' => 'boolean',
    ];

    protected static function boot(): void
    {
        parent::boot();
        static::creating(function (Trip $trip) {
            if (empty($trip->invite_token)) {
                $trip->invite_token = Str::random(32);
            }
        });
    }

    /** Trips the user owns or has accepted an invite to. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->where(fn ($q) => $q
            ->where($q->qualifyColumn('user_id'), $user->id)
            ->orWhereHas('members', fn ($m) => $m->where('user_id', $user->id)->where('invite_status', 'accepted')));
    }

    /** Trips the user may add expenses to (mirrors TripPolicy::addExpense). */
    public function scopeOpenForExpensesBy(Builder $query, User $user): void
    {
        $query->whereHas('members', fn ($m) => $m
            ->where('user_id', $user->id)
            ->where('invite_status', 'accepted')
            ->where('is_active', true))
            ->where(fn ($q) => $q
                ->where($q->qualifyColumn('user_id'), $user->id)
                ->orWhereNotIn('status', self::CLOSED_STATUSES));
    }

    public function isManagedBy(?User $user): bool
    {
        return $user !== null && $this->user_id === $user->id;
    }

    public function isClosed(): bool
    {
        return in_array($this->status, self::CLOSED_STATUSES, true);
    }

    /** The accepted membership of a user on this trip, if any. */
    public function membershipOf(User $user): ?TripMember
    {
        // Asked once per row by policies on list pages, so remember the answer
        return once(fn () => $this->members()
            ->where('user_id', $user->id)
            ->where('invite_status', 'accepted')
            ->first());
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->trip_type]['label'] ?? 'Trip';
    }

    public function getTypeIconAttribute(): string
    {
        return self::TYPES[$this->trip_type]['icon'] ?? 'map';
    }

    /** "Day 2 of 5" during the trip, "In 3 days" before it, otherwise its dates. */
    public function getTimingLabelAttribute(): ?string
    {
        if (! $this->start_date) {
            return $this->date_range;
        }

        // Calendar days as the people using the app count them
        $today = CarbonImmutable::parse(LocalTime::today());
        $start = CarbonImmutable::parse($this->start_date->toDateString());
        $end = CarbonImmutable::parse(($this->end_date ?? $this->start_date)->toDateString());

        return match (true) {
            $today->lt($start) => $start->isSameDay($today->addDay()) ? 'Tomorrow' : 'In '.(int) $today->diffInDays($start).' days',
            $today->lte($end) => 'Day '.((int) $start->diffInDays($today) + 1).' of '.((int) $start->diffInDays($end) + 1),
            default => $this->date_range,
        };
    }

    /** "12 – 18 Dec 2026", "28 Dec 2026 – 2 Jan 2027" or null when undated. */
    public function getDateRangeAttribute(): ?string
    {
        [$start, $end] = [$this->start_date, $this->end_date];

        if (! $start) {
            return $end ? 'Until '.$end->format('j M Y') : null;
        }
        if (! $end || $start->isSameDay($end)) {
            return $start->format('j M Y');
        }

        $from = match (true) {
            $start->isSameMonth($end) => $start->format('j'),
            $start->isSameYear($end) => $start->format('j M'),
            default => $start->format('j M Y'),
        };

        return $from.' – '.$end->format('j M Y');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(TripMember::class);
    }

    public function activeMembers(): HasMany
    {
        return $this->hasMany(TripMember::class)->where('is_active', true);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function groupExpenses(): HasMany
    {
        return $this->hasMany(Expense::class)
            ->where('split_type', '!=', 'personal');
    }

    public function carGroups(): HasMany
    {
        return $this->hasMany(CarGroup::class);
    }

    public function settlements(): HasMany
    {
        return $this->hasMany(Settlement::class);
    }

    public function stops(): HasMany
    {
        // Chronological: timed stops first within a day, then in the order they were added
        return $this->hasMany(TripStop::class)
            ->orderBy('visit_date')
            ->orderByRaw('visit_time IS NULL')
            ->orderBy('visit_time')
            ->orderBy('sort_order');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(TripAuditLog::class);
    }

    public function refreshTotals(): void
    {
        $total = $this->groupExpenses()->where('approval_status', 'approved')->sum('amount');
        $count = $this->activeMembers()->count();
        $this->update(['total_spend' => $total, 'member_count' => $count]);
    }
}
