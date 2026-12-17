<?php

namespace Modules\Trip\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Expense\Models\Expense;
use Modules\Expense\Models\ExpenseSplit;
use Modules\Member\Models\Person;
use Modules\Member\Services\PeopleDirectory;
use Modules\Settlement\Models\Settlement;

class TripMember extends Model
{
    use HasFactory;

    protected $fillable = [
        'trip_id', 'user_id', 'person_id', 'guest_name', 'guest_phone', 'invite_email',
        'invite_otp', 'upi_id', 'is_active', 'role', 'invite_status',
        'invite_sent_at', 'invite_accepted_at', 'invite_token_expires_at', 'joined_at',
    ];

    // Serialised members reach the browser through JSON responses
    protected $hidden = ['invite_otp'];

    protected $casts = [
        'is_active' => 'boolean',
        'joined_at' => 'datetime',
        'invite_sent_at' => 'datetime',
        'invite_accepted_at' => 'datetime',
        'invite_token_expires_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (TripMember $member) {
            $member->person_id ??= app(PeopleDirectory::class)->resolve($member)->id;
        });

        static::updated(function (TripMember $member) {
            if ($member->wasChanged(['user_id', 'invite_status']) && $member->user_id && $member->hasAccepted()) {
                app(PeopleDirectory::class)->attachAccount($member);
            }
        });
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    /** Unexpired invites addressed to this user on trips that still exist. */
    public function scopeAwaitingReplyFrom(Builder $query, User $user): void
    {
        $query->where('invite_status', 'pending')
            ->where(fn ($q) => $q->where('user_id', $user->id)->orWhere('invite_email', $user->email))
            ->where(fn ($q) => $q->whereNull('invite_token_expires_at')->orWhere('invite_token_expires_at', '>', now()))
            ->whereHas('trip');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function hasAccepted(): bool
    {
        return $this->invite_status === 'accepted';
    }

    public function inviteExpired(): bool
    {
        return $this->invite_token_expires_at !== null
            && $this->invite_token_expires_at->isPast();
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function expensesPaid(): HasMany
    {
        return $this->hasMany(Expense::class, 'paid_by_member_id');
    }

    public function splits(): HasMany
    {
        return $this->hasMany(ExpenseSplit::class);
    }

    public function settlements(): HasMany
    {
        return $this->hasMany(Settlement::class, 'payer_member_id');
    }

    public function settlementsReceived(): HasMany
    {
        return $this->hasMany(Settlement::class, 'receiver_member_id');
    }

    public function getDisplayNameAttribute(): string
    {
        // Until an invite is accepted, show what the organiser typed rather than
        // the account name behind the email address.
        if ($this->invite_status === 'pending' && $this->guest_name) {
            return $this->guest_name;
        }

        return $this->user?->name ?? $this->guest_name ?? $this->invite_email ?? 'Former member';
    }

    /** UPI ID to pay this person: the trip-specific one wins over the profile. */
    public function getPayableUpiAttribute(): ?string
    {
        return $this->upi_id ?: $this->user?->upi_id;
    }

    /**
     * Whether removing this member would lose ledger history. Deleted expenses
     * count too, because their rows still reference the member.
     */
    public function hasFinancialHistory(): bool
    {
        return $this->expensesPaid()->withTrashed()->exists()
            || $this->splits()->exists()
            || $this->settlements()->exists()
            || $this->settlementsReceived()->exists();
    }
}
