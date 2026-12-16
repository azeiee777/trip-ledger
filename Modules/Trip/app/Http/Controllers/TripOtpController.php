<?php

namespace Modules\Trip\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Core\Services\AuditLogService;
use Modules\Trip\Models\Trip;
use Modules\Trip\Models\TripMember;

class TripOtpController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    private const LOCKOUT_SECONDS = 900;

    public function __construct(private AuditLogService $auditLog) {}

    public function show(Request $request, Trip $trip)
    {
        return view('trip::otp-verify', [
            'trip' => $trip,
            // Trip addresses are guessable numbers, so the name is only shown to
            // people who followed the signed link from their invite.
            'showTripName' => $request->hasValidSignature(),
        ]);
    }

    public function verify(Request $request, Trip $trip)
    {
        $validated = $request->validate([
            'email' => 'required|email|max:255',
            'otp' => 'required|digits:6',
        ], ['otp.digits' => 'The code has 6 digits.'], ['otp' => 'code']);

        $email = Str::lower($validated['email']);

        // Counted per invite rather than per visitor: changing IP address must
        // not buy more guesses at a six-digit code.
        $limiterKey = "trip-otp:{$trip->id}:".sha1($email);

        if (RateLimiter::tooManyAttempts($limiterKey, self::MAX_ATTEMPTS)) {
            $minutes = (int) ceil(RateLimiter::availableIn($limiterKey) / 60);

            throw ValidationException::withMessages([
                'otp' => "Too many attempts. Try again in {$minutes} ".Str::plural('minute', $minutes).', or ask the trip organiser for a new code.',
            ]);
        }

        $member = $trip->members()
            ->where('invite_email', $email)
            ->where('invite_status', 'pending')
            ->whereNotNull('invite_otp')
            ->first();

        if (! $member || ! hash_equals((string) $member->invite_otp, $validated['otp'])) {
            RateLimiter::hit($limiterKey, self::LOCKOUT_SECONDS);

            // One message for every case, so the form cannot be used to find out
            // who was invited to which trip.
            throw ValidationException::withMessages([
                'otp' => 'That email and code don’t match an open invite. Check the code, or sign in if you have already joined.',
            ]);
        }

        if ($member->inviteExpired()) {
            throw ValidationException::withMessages([
                'otp' => 'This code has expired. Ask the trip organiser to send the invite again.',
            ]);
        }

        RateLimiter::clear($limiterKey);

        $account = User::where('email', $email)->first();

        $member->update([
            'user_id' => $account?->id ?? $member->user_id,
            'invite_status' => 'accepted',
            'invite_accepted_at' => now(),
            'invite_otp' => null,
            'is_active' => true,
            'joined_at' => $member->joined_at ?? now(),
        ]);

        $trip->refreshTotals();
        $this->auditLog->log($trip->id, $account?->id, 'member_joined');

        if ($account && $request->user()?->is($account)) {
            return redirect()->route('trips.show', $trip)->with('success', "You joined {$trip->name}.");
        }

        return $account
            ? $this->toSignIn($email)
            : $this->toGuestView($request, $trip, $member, $email);
    }

    private function toSignIn(string $email)
    {
        return redirect()->route('login')
            ->with('status', 'Invite accepted. Sign in to open the trip.')
            ->with('login_prefill_email', $email);
    }

    /** People without an account can follow the trip from this browser right away. */
    private function toGuestView(Request $request, Trip $trip, TripMember $member, string $email)
    {
        $request->session()->regenerate();
        $request->session()->put("trip_guest_{$trip->id}", $member->id);
        $request->session()->put('invited_email', $email);

        return redirect()->route('trips.guest', $trip)->with('success', "You joined {$trip->name}.");
    }
}
