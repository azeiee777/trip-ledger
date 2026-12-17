<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Give everyone who already exists a person record.
     *
     * Only the new people table and trip_members.person_id are written. Expenses,
     * shares and payments keep pointing at the same trip members, so no amount
     * can change. Uses plain queries, so later changes to the models cannot
     * change what this migration does. Safe to run again after an interruption.
     */
    public function up(): void
    {
        DB::transaction(function () {
            $now = now();

            $linked = DB::table('people')->whereNotNull('user_id')->pluck('id', 'user_id');

            foreach (DB::table('users')->whereNull('deleted_at')->orderBy('id')->get() as $user) {
                $linked[$user->id] ??= DB::table('people')->insertGetId([
                    'user_id' => $user->id, 'name' => $user->name, 'email' => $user->email,
                    'phone' => $user->phone, 'upi_id' => $user->upi_id, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }

            foreach (DB::table('trips')->orderBy('id')->get(['id', 'user_id']) as $trip) {
                $members = DB::table('trip_members')->where('trip_id', $trip->id)->orderBy('id')->get();
                $onTrip = $members->pluck('person_id')->filter()->all();

                foreach ($members->whereNull('person_id') as $member) {
                    $personId = $member->user_id && $member->invite_status === 'accepted'
                        ? ($linked[$member->user_id] ?? null)
                        : null;

                    $personId ??= $this->guest($trip->user_id, $member, $onTrip) ?? $this->createGuest($trip->user_id, $member, $now);

                    DB::table('trip_members')->where('id', $member->id)->update(['person_id' => $personId]);
                    $onTrip[] = $personId;
                }
            }
        });
    }

    /**
     * The same organiser's "Imran" on two trips is one Imran, unless both are on
     * this trip or their contact details disagree.
     */
    private function guest(int $organiserId, object $member, array $onTrip): ?int
    {
        $candidates = DB::table('people')
            ->whereNull('user_id')
            ->where('created_by', $organiserId)
            ->whereNotIn('id', $onTrip)
            ->orderBy('id')
            ->get();

        $same = fn (?string $a, ?string $b) => $a && $b && mb_strtolower(trim($a)) === mb_strtolower(trim($b));
        $clash = fn (?string $a, ?string $b) => $a && $b && ! $same($a, $b);

        $match = $candidates->first(fn ($p) => $same($p->email, $member->invite_email))
            ?? $candidates->first(fn ($p) => $same($p->name, $member->guest_name)
                && ! $clash($p->email, $member->invite_email)
                && ! $clash($p->phone, $member->guest_phone)
                && ! $clash($p->upi_id, $member->upi_id));

        if (! $match) {
            return null;
        }

        // Keep details that were only filled in on one of the trips
        $missing = array_filter([
            'email' => $match->email ? null : $member->invite_email,
            'phone' => $match->phone ? null : $member->guest_phone,
            'upi_id' => $match->upi_id ? null : $member->upi_id,
        ]);

        if ($missing) {
            DB::table('people')->where('id', $match->id)->update($missing);
        }

        return $match->id;
    }

    private function createGuest(int $organiserId, object $member, $now): int
    {
        return DB::table('people')->insertGetId([
            'created_by' => $organiserId,
            'name' => $member->guest_name ?: ($member->invite_email ? strstr($member->invite_email, '@', true) : 'Former member'),
            'email' => $member->invite_email,
            'phone' => $member->guest_phone,
            'upi_id' => $member->upi_id ? mb_substr($member->upi_id, 0, 100) : null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        // The records go together with their table in the previous migration
    }
};
