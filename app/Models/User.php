<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Modules\Member\Models\Person;
use Modules\Member\Services\PeopleDirectory;
use Modules\Trip\Models\Trip;
use Modules\Trip\Models\TripMember;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name', 'email', 'password', 'phone', 'upi_id', 'avatar', 'google_id',
    ];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::created(fn (User $user) => app(PeopleDirectory::class)->forUser($user));
        static::updated(fn (User $user) => app(PeopleDirectory::class)->syncFromAccount($user));
    }

    /** Whether signing in also needs a code from an authenticator app. */
    public function hasTwoFactor(): bool
    {
        return $this->two_factor_confirmed_at !== null && $this->two_factor_secret !== null;
    }

    /** The user's own entry in the people list. */
    public function person()
    {
        return $this->hasOne(Person::class);
    }

    public function trips()
    {
        return $this->hasMany(Trip::class);
    }

    public function tripMemberships()
    {
        return $this->hasMany(TripMember::class);
    }
}
