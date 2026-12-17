<?php

namespace Modules\Member\Services;

use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Modules\Core\Mail\TripInviteMail;
use Modules\Core\Services\AuditLogService;
use Modules\Member\Models\Person;
use Modules\Trip\Models\Trip;
use Modules\Trip\Models\TripMember;

/** Puts people on trips and gives them access. Being on a trip never waits for access. */
class TripInviter
{
    private const INVITE_DAYS = 7;

    public function __construct(
        private PeopleDirectory $directory,
        private AuditLogService $auditLog,
    ) {}

    /**
     * Add a person from the list. They share expenses from now on; whoever has an
     * email address also gets an invite waiting for them.
     */
    public function add(Trip $trip, Person $person, User $by): TripMember
    {
        $existing = $trip->members()->where('person_id', $person->id)->first();

        if ($existing) {
            return $existing;
        }

        $email = $person->email;

        // An address can only be used once per trip
        if ($email && $trip->members()->where('invite_email', $email)->exists()) {
            $email = null;
        }

        $member = $trip->members()->create([
            'person_id' => $person->id,
            'user_id' => $person->user_id ?? ($email ? User::where('email', $email)->value('id') : null),
            'guest_name' => $person->name,
            'guest_phone' => $person->hasAccount() ? null : $person->phone,
            'upi_id' => $person->hasAccount() ? null : $person->upi_id,
            'invite_email' => $email,
            'role' => 'member',
            'invite_status' => $email ? 'pending' : 'accepted',
            'is_active' => true,
            'joined_at' => $email ? null : now(),
        ]);

        $this->auditLog->log($trip->id, $by->id, $email ? 'member_invited' : 'member_added', null, ['name' => $member->display_name]);

        return $member;
    }

    /** Add somebody by name, reusing the organiser's existing entry if there is one. */
    public function addByName(Trip $trip, string $name, User $by): TripMember
    {
        return $this->add($trip, $this->directory->findOrAdd($trip->user_id, ['name' => $name], $trip), $by);
    }

    /**
     * Send (or send again) the invite email with a fresh join code.
     *
     * @return array{sent: bool, name: string, email: string, otp: string}
     */
    public function invite(Trip $trip, TripMember $member): array
    {
        $email = $member->invite_email ?? $member->user->email;
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $member->update([
            'invite_email' => $email,
            'invite_otp' => $otp,
            'invite_status' => 'pending',
            'invite_token_expires_at' => now()->addDays(self::INVITE_DAYS),
        ]);

        try {
            Mail::to($email)->send(new TripInviteMail($trip, $member, URL::signedRoute('trips.otp.show', $trip), $otp));
            $member->update(['invite_sent_at' => now()]);
            $sent = true;
        } catch (\Throwable $e) {
            report($e);
            $sent = false;
        }

        // The organiser also gets the code, so it can be passed on in person
        return ['sent' => $sent, 'name' => $member->display_name, 'email' => $email, 'otp' => $otp];
    }
}
