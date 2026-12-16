<?php

namespace Modules\Member\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Modules\Core\Mail\TripInviteMail;
use Modules\Core\Services\AuditLogService;
use Modules\Trip\Models\CarGroup;
use Modules\Trip\Models\Trip;
use Modules\Trip\Models\TripMember;

class MemberController extends Controller
{
    private const INVITE_DAYS = 7;

    public function __construct(private AuditLogService $auditLog) {}

    public function store(Request $request, Trip $trip)
    {
        $this->authorize('update', $trip);

        $this->normaliseEmail($request);

        $validated = $request->validateWithBag('addMember', [
            'guest_name' => 'required|string|max:100',
            'guest_phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+()\-\s]+$/'],
            'invite_email' => 'nullable|email|max:255',
            'upi_id' => ['nullable', 'string', 'max:100', 'regex:/^[\w.\-]+@[\w.\-]+$/'],
        ], $this->memberMessages(), ['guest_name' => 'name']);

        $email = $validated['invite_email'] ?? null;

        if ($email && $this->emailTaken($trip, $email)) {
            return back()->withInput()->withErrors(
                ['invite_email' => 'Someone on this trip already uses that email address.'],
                'addMember',
            );
        }

        // Without an email the person is an offline participant and takes part
        // right away. With one they have to accept the invite first.
        $member = $trip->members()->create([
            ...$validated,
            'user_id' => $email ? User::where('email', $email)->value('id') : null,
            'role' => 'member',
            'invite_status' => $email ? 'pending' : 'accepted',
            'is_active' => ! $email,
            'joined_at' => $email ? null : now(),
        ]);

        $trip->refreshTotals();

        $this->auditLog->log($trip->id, $request->user()->id, $email ? 'member_invited' : 'member_added', null, ['name' => $member->display_name]);

        return $email
            ? $this->sendInvite($trip, $member)
            : $this->toMembers($trip)->with('success', "{$member->display_name} added to the trip.");
    }

    public function update(Request $request, Trip $trip, TripMember $member)
    {
        $this->authorize('update', $trip);
        $this->ensureOnTrip($member, $trip);

        $validated = $request->validateWithBag("member{$member->id}", [
            'guest_name' => [$member->user_id ? 'nullable' : 'required', 'string', 'max:100'],
            'guest_phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+()\-\s]+$/'],
            'upi_id' => ['nullable', 'string', 'max:100', 'regex:/^[\w.\-]+@[\w.\-]+$/'],
        ], $this->memberMessages(), ['guest_name' => 'name']);

        $member->update($validated);

        return $this->toMembers($trip)->with('success', "{$member->display_name} updated.");
    }

    public function toggle(Request $request, Trip $trip, TripMember $member)
    {
        $this->authorize('update', $trip);
        $this->ensureOnTrip($member, $trip);
        abort_if($member->role === 'admin', 403, 'The trip organiser cannot be deactivated.');

        $member->update(['is_active' => ! $member->is_active]);
        $trip->refreshTotals();

        $this->auditLog->log($trip->id, $request->user()->id, $member->is_active ? 'member_activated' : 'member_deactivated', null, ['name' => $member->display_name]);

        return $this->toMembers($trip)->with('success', $member->is_active
            ? "{$member->display_name} is included in new expenses again."
            : "{$member->display_name} is left out of new expenses. Existing balances are unchanged.");
    }

    public function destroy(Request $request, Trip $trip, TripMember $member)
    {
        $this->authorize('update', $trip);
        $this->ensureOnTrip($member, $trip);
        abort_if($member->role === 'admin', 403, 'The trip organiser cannot be removed.');

        if ($member->hasFinancialHistory()) {
            return $this->toMembers($trip)->with('error', "{$member->display_name} is part of this trip’s expenses or payments, so they cannot be removed. Deactivate them instead.");
        }

        DB::transaction(function () use ($trip, $member) {
            // Car groups keep member IDs in a JSON column, which no foreign key cleans up
            foreach ($trip->carGroups as $group) {
                $remaining = array_values(array_filter($group->member_ids ?? [], fn ($id) => (int) $id !== $member->id));

                if (count($remaining) !== count($group->member_ids ?? [])) {
                    $group->update(['member_ids' => $remaining]);
                }
            }

            $member->delete();
            $trip->refreshTotals();
        });

        $this->auditLog->log($trip->id, $request->user()->id, 'member_removed', ['name' => $member->display_name], null);

        return $this->toMembers($trip)->with('success', "{$member->display_name} removed from the trip.");
    }

    public function resendInvite(Trip $trip, TripMember $member)
    {
        $this->authorize('update', $trip);
        $this->ensureOnTrip($member, $trip);

        if ($member->invite_status === 'accepted') {
            return $this->toMembers($trip)->with('error', "{$member->display_name} has already joined this trip.");
        }

        if (! $member->invite_email && ! $member->user?->email) {
            return $this->toMembers($trip)->with('error', "Add an email address for {$member->display_name} first.");
        }

        return $this->sendInvite($trip, $member);
    }

    /** Add an email to an offline participant, or correct one that has not been accepted yet. */
    public function updateEmail(Request $request, Trip $trip, TripMember $member)
    {
        $this->authorize('update', $trip);
        $this->ensureOnTrip($member, $trip);
        abort_if($member->role === 'admin', 403, 'The trip organiser’s email comes from their account.');

        if ($member->invite_status === 'accepted' && $member->user_id) {
            return $this->toMembers($trip)->with('error', "{$member->display_name} has already joined with their own account.");
        }

        $this->normaliseEmail($request);

        $validated = $request->validateWithBag("member{$member->id}", ['invite_email' => 'required|email|max:255']);

        if ($this->emailTaken($trip, $validated['invite_email'], $member)) {
            return back()->withInput()->withErrors(
                ['invite_email' => 'Someone else on this trip already uses that email address.'],
                "member{$member->id}",
            );
        }

        // Taking part and having access are separate: someone already sharing
        // expenses keeps doing so while their invite is outstanding.
        $member->update([
            'invite_email' => $validated['invite_email'],
            'user_id' => User::where('email', $validated['invite_email'])->value('id'),
            'invite_status' => 'pending',
            'invite_accepted_at' => null,
        ]);

        return $this->sendInvite($trip, $member->unsetRelation('user'));
    }

    /** Invalidate the shareable join link and issue a new one. */
    public function resetInviteLink(Request $request, Trip $trip)
    {
        $this->authorize('update', $trip);

        $trip->update(['invite_token' => Str::random(32)]);
        $this->auditLog->log($trip->id, $request->user()->id, 'invite_link_reset');

        return $this->toMembers($trip)->with('success', 'Invite link reset. The old link no longer works.');
    }

    public function storeCarGroup(Request $request, Trip $trip)
    {
        $this->authorize('update', $trip);

        $validated = $request->validateWithBag('carGroup', [
            'name' => 'required|string|max:100',
            'member_ids' => 'required|array|min:1',
            'member_ids.*' => ['integer', 'distinct', Rule::exists('trip_members', 'id')->where('trip_id', $trip->id)],
        ], [
            'member_ids.required' => 'Choose who rides in this car.',
            'member_ids.*.exists' => 'Everyone in the car must be part of this trip.',
        ]);

        $carGroup = CarGroup::create([
            'trip_id' => $trip->id,
            'name' => $validated['name'],
            'member_ids' => array_map(intval(...), array_values($validated['member_ids'])),
        ]);

        $this->auditLog->log($trip->id, $request->user()->id, 'car_group_created', null, ['name' => $carGroup->name]);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'car_group' => $carGroup]);
        }

        return $this->toMembers($trip)->with('success', "Car group “{$carGroup->name}” created.");
    }

    public function destroyCarGroup(Request $request, Trip $trip, CarGroup $carGroup)
    {
        $this->authorize('update', $trip);
        abort_unless($carGroup->trip_id === $trip->id, 404);

        $carGroup->delete();
        $this->auditLog->log($trip->id, $request->user()->id, 'car_group_removed', ['name' => $carGroup->name], null);

        return $this->toMembers($trip)->with('success', "Car group “{$carGroup->name}” removed. Expenses split with it keep their shares.");
    }

    private function sendInvite(Trip $trip, TripMember $member): RedirectResponse
    {
        $email = $member->invite_email ?? $member->user->email;
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $member->update([
            'invite_email' => $email,
            'invite_otp' => $otp,
            'invite_status' => 'pending',
            'invite_token_expires_at' => now()->addDays(self::INVITE_DAYS),
        ]);

        $sent = true;

        try {
            Mail::to($email)->send(new TripInviteMail($trip, $member, URL::signedRoute('trips.otp.show', $trip), $otp));
            $member->update(['invite_sent_at' => now()]);
        } catch (\Throwable $e) {
            report($e);
            $sent = false;
        }

        // The organiser also gets the code, so it can be passed on in person
        return $this->toMembers($trip)->with('success_otp', [
            'sent' => $sent,
            'name' => $member->display_name,
            'email' => $email,
            'otp' => $otp,
        ]);
    }

    private function emailTaken(Trip $trip, string $email, ?TripMember $except = null): bool
    {
        return $trip->members()
            ->when($except, fn ($q) => $q->whereKeyNot($except->id))
            ->where(fn ($q) => $q
                ->where('invite_email', $email)
                ->orWhereHas('user', fn ($u) => $u->where('email', $email)))
            ->exists();
    }

    private function normaliseEmail(Request $request): void
    {
        if (is_string($request->input('invite_email'))) {
            $request->merge(['invite_email' => Str::lower(trim($request->input('invite_email')))]);
        }
    }

    private function memberMessages(): array
    {
        return [
            'upi_id.regex' => 'Enter a UPI ID like name@bank.',
            'guest_phone.regex' => 'Enter a phone number using digits, spaces, + or -.',
        ];
    }

    private function ensureOnTrip(TripMember $member, Trip $trip): void
    {
        abort_unless($member->trip_id === $trip->id, 404);
    }

    private function toMembers(Trip $trip): RedirectResponse
    {
        return redirect()->route('trips.show', ['trip' => $trip, 'tab' => 'members']);
    }
}
