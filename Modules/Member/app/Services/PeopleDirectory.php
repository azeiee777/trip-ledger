<?php

namespace Modules\Member\Services;

use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Member\Models\Person;
use Modules\Trip\Models\Trip;
use Modules\Trip\Models\TripMember;

/** Decides which person a trip member is, and keeps that true as accounts appear. */
class PeopleDirectory
{
    /** Account fields that are copied to the account holder's person record. */
    private const SYNCED = ['name', 'email', 'phone', 'upi_id'];

    public function forUser(User $user): Person
    {
        return Person::firstOrCreate(['user_id' => $user->id], $user->only(self::SYNCED));
    }

    public function syncFromAccount(User $user): void
    {
        if ($user->wasChanged(self::SYNCED)) {
            Person::where('user_id', $user->id)->first()?->update($user->only(self::SYNCED));
        }
    }

    /** The person behind a trip member that is about to be created. */
    public function resolve(TripMember $member): Person
    {
        if ($member->user_id && ($member->invite_status ?? 'accepted') === 'accepted') {
            return $this->forUser(User::findOrFail($member->user_id));
        }

        $trip = Trip::withTrashed()->findOrFail($member->trip_id);

        return $this->findOrAdd($trip->user_id, [
            'name' => $member->guest_name ?: Str::before((string) $member->invite_email, '@') ?: 'Guest',
            'email' => $member->invite_email,
            'phone' => $member->guest_phone,
            'upi_id' => $member->upi_id,
        ], $trip);
    }

    /**
     * Reuse somebody from the organiser's list when the email or name matches,
     * otherwise add them. Two people with the same name on one trip are two people.
     */
    public function findOrAdd(int $ownerId, array $details, ?Trip $trip = null): Person
    {
        $details = array_filter(array_map(fn ($value) => is_string($value) ? trim($value) : $value, $details));

        $candidates = Person::whereNull('user_id')
            ->where('created_by', $ownerId)
            ->when($trip, fn ($q) => $q->whereDoesntHave('memberships', fn ($m) => $m->where('trip_id', $trip->id)))
            ->where(fn ($q) => $q
                ->whereRaw('LOWER(name) = ?', [Str::lower($details['name'])])
                ->when($details['email'] ?? null, fn ($w, $email) => $w->orWhere('email', $email)))
            ->orderBy('id')
            ->get();

        $match = $candidates->first(fn (Person $p) => ($details['email'] ?? null) && $p->email === $details['email'])
            ?? $candidates->first(fn (Person $p) => collect(['email', 'phone', 'upi_id'])
                ->every(fn ($key) => ! $p->$key || ! ($details[$key] ?? null) || Str::lower($p->$key) === Str::lower($details[$key])));

        if (! $match) {
            return Person::create([...$details, 'created_by' => $ownerId]);
        }

        // Fill gaps, never overwrite what somebody already entered
        $match->fill(collect($details)->except('name')->reject(fn ($value, $key) => (bool) $match->$key)->all())->save();

        return $match;
    }

    /** An invite was accepted: the guest turns out to be this account holder. */
    public function attachAccount(TripMember $member): void
    {
        $account = $this->forUser($member->user()->firstOrFail());
        $guest = $member->person;

        if ($guest?->is($account)) {
            return;
        }

        if ($guest && ! $guest->hasAccount() && $this->tripsInCommon($guest, $account)->isEmpty()) {
            $this->move($guest, $account);

            return;
        }

        $member->updateQuietly(['person_id' => $account->id]);
    }

    /**
     * Link trips a person was invited to before they had an account. Only call
     * this once the email address is verified.
     */
    public function claimInvites(User $user): void
    {
        TripMember::where('invite_email', $user->email)
            ->whereNull('user_id')
            ->get()
            ->each(fn (TripMember $member) => $member->update(['user_id' => $user->id]));
    }

    /** Combine a duplicate with the person it duplicates. */
    public function merge(Person $duplicate, Person $person): void
    {
        if ($duplicate->is($person) || $duplicate->hasAccount()) {
            throw new DomainException('These two records cannot be merged.');
        }

        $shared = $this->tripsInCommon($duplicate, $person);

        if ($shared->isNotEmpty()) {
            throw new DomainException("Both are on {$shared->first()}, so they must be two different people.");
        }

        DB::transaction(function () use ($duplicate, $person) {
            if ($person->hasAccount()) {
                // Being merged into an account does not open the trips to it: the
                // account holder is invited and decides.
                $duplicate->memberships()->get()->each->update([
                    'user_id' => $person->user_id,
                    'invite_email' => $person->email,
                    'invite_status' => 'pending',
                    'invite_token_expires_at' => null,
                ]);
            }

            $this->move($duplicate, $person);
        });
    }

    private function move(Person $from, Person $to): void
    {
        DB::transaction(function () use ($from, $to) {
            TripMember::where('person_id', $from->id)->update(['person_id' => $to->id]);

            $details = ['phone', 'upi_id', 'city', 'food_preference', 'emergency_contact', ...($to->hasAccount() ? [] : ['email'])];
            $to->fill(collect($details)
                ->filter(fn ($key) => ! $to->$key && $from->$key)
                // What an account holder has not entered themselves stays theirs to add
                ->reject(fn ($key) => $to->hasAccount() && in_array($key, ['phone', 'upi_id'], true))
                ->mapWithKeys(fn ($key) => [$key => $from->$key])
                ->all())->save();

            if (! $to->hasAccount()) {
                $to->memberships()->update(['guest_name' => $to->name, 'guest_phone' => $to->phone, 'upi_id' => $to->upi_id]);
            }

            $from->delete();
        });
    }

    /** Names of trips both people are on. */
    private function tripsInCommon(Person $a, Person $b)
    {
        return Trip::withTrashed()
            ->whereHas('members', fn ($q) => $q->where('person_id', $a->id))
            ->whereHas('members', fn ($q) => $q->where('person_id', $b->id))
            ->pluck('name');
    }
}
