<?php

namespace Modules\Member\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Trip\Models\TripMember;

/**
 * Someone who travels. A person is the same record on every trip, whether or not
 * they ever create an account.
 */
class Person extends Model
{
    public const FOOD = [
        'veg' => 'Vegetarian',
        'egg' => 'Eggetarian',
        'nonveg' => 'Non-vegetarian',
        'jain' => 'Jain',
        'vegan' => 'Vegan',
    ];

    protected $table = 'people';

    protected $fillable = [
        'user_id', 'created_by', 'name', 'email', 'phone', 'upi_id',
        'city', 'food_preference', 'emergency_contact',
    ];

    // Contact details are shown on purpose, never by serialising the model
    protected $visible = ['id', 'name'];

    protected static function booted(): void
    {
        // Trip members carry a copy of the name and contact details, which keeps
        // trip pages at one query. The person is the source for people without
        // an account; an account holder's name comes from their account.
        static::updated(function (Person $person) {
            if ($person->user_id === null && $person->wasChanged(['name', 'phone', 'upi_id'])) {
                $person->memberships()->update([
                    'guest_name' => $person->name,
                    'guest_phone' => $person->phone,
                    'upi_id' => $person->upi_id,
                ]);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(TripMember::class);
    }

    public function hasAccount(): bool
    {
        return $this->user_id !== null;
    }

    /** People the user added, plus everyone on a trip they can open. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->where(fn ($q) => $q
            ->where('created_by', $user->id)
            ->orWhere('user_id', $user->id)
            ->orWhereHas('memberships', fn ($m) => $m->whereHas('trip', fn ($t) => $t->visibleTo($user))));
    }

    /** People without an account whose details the user may fill in (see PersonPolicy). */
    public function scopeLookedAfterBy(Builder $query, User $user): void
    {
        $query->whereNull('user_id')->where(fn ($q) => $q
            ->where('created_by', $user->id)
            ->orWhereHas('memberships', fn ($m) => $m->whereHas('trip', fn ($t) => $t->where('user_id', $user->id))));
    }

    public function scopeOthers(Builder $query, User $user): void
    {
        $query->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', '!=', $user->id));
    }

    public function getFoodLabelAttribute(): ?string
    {
        return self::FOOD[$this->food_preference] ?? null;
    }

    /** Details worth filling in because other features use them. */
    public function getMissingDetailsAttribute(): array
    {
        return array_keys(array_filter([
            'email' => ! $this->email,
            'phone' => ! $this->phone,
            'UPI ID' => ! $this->upi_id,
        ]));
    }

    /** Digits only, with India's country code when a ten-digit number was saved. */
    public function getWhatsappNumberAttribute(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->phone);

        return match (true) {
            strlen($digits) < 10 => null,
            strlen($digits) === 10 => '91'.$digits,
            strlen($digits) === 11 && $digits[0] === '0' => '91'.substr($digits, 1),
            default => $digits,
        };
    }
}
