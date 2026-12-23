<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Support\Device;
use App\Support\TwoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Modules\Member\Services\PeopleDirectory;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request, PeopleDirectory $directory, TwoFactor $twoFactor): View
    {
        $user = $request->user();
        $setup = null;

        if ($user->two_factor_secret && ! $user->two_factor_confirmed_at) {
            $url = $twoFactor->setupUrl($user, $user->two_factor_secret);
            $setup = ['url' => $url, 'qr' => $twoFactor->qrSvg($url), 'secret' => trim(chunk_split($user->two_factor_secret, 4, ' '))];
        }

        return view('profile.edit', [
            'user' => $user,
            'person' => $directory->forUser($user),
            'ownedTrips' => $user->trips()->count(),
            'setup' => $setup,
            'devices' => $this->devices($request),
        ]);
    }

    /** Where the user is signed in. Only the database session store can list them. */
    private function devices(Request $request): Collection
    {
        if (config('session.driver') !== 'database') {
            return collect();
        }

        return DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))
            ->where('user_id', $request->user()->getAuthIdentifier())
            ->orderByDesc('last_activity')
            ->limit(20)
            ->get()
            ->map(fn ($row) => (object) [
                'name' => Device::describe($row->user_agent),
                'phone' => Device::isPhone($row->user_agent),
                'ip' => $row->ip_address ?: 'Unknown address',
                'last' => Carbon::createFromTimestamp($row->last_activity),
                'current' => $row->id === $request->session()->getId(),
            ])
            ->sortByDesc('current')
            ->values();
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request, PeopleDirectory $directory): RedirectResponse
    {
        $travel = $request->safe()->only(['city', 'food_preference', 'emergency_contact']);
        $user = $request->user()->fill($request->safe()->except(array_keys($travel)));
        $emailChanged = $user->isDirty('email');

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $user->save();
        $directory->forUser($user)->update($travel);

        if ($emailChanged) {
            try {
                $user->sendEmailVerificationNotification();
            } catch (TransportExceptionInterface $e) {
                report($e);
            }
        }

        return Redirect::route('profile.edit')->with('success', $emailChanged
            ? 'Profile saved. Confirm your new email address using the link we sent you.'
            : 'Profile saved.');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        DB::transaction(function () use ($user) {
            // Other travellers still need a readable ledger, so each trip keeps the
            // name. Everything that identifies the account itself is cleared, which
            // also frees the email address for signing up again.
            $user->tripMemberships()->update(['guest_name' => $user->name]);
            $user->tripMemberships()->update(['invite_email' => null, 'invite_otp' => null]);

            // The person stays on those trips as somebody without an account
            $user->person?->fill([
                'user_id' => null, 'email' => null, 'phone' => null, 'upi_id' => null,
                'city' => null, 'food_preference' => null, 'emergency_contact' => null,
            ])->save();

            $user->forceFill([
                'name' => 'Deleted user',
                'email' => "deleted-{$user->id}-".Str::lower(Str::random(8)).'@deleted.invalid',
                'email_verified_at' => null,
                'password' => Str::random(40),
                'remember_token' => null,
                'phone' => null,
                'upi_id' => null,
                'avatar' => null,
                'google_id' => null,
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
            ])->save();

            // Session rows hold a browser and a network address
            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
            }

            $user->delete();
        });

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/')->with('status', 'Your account has been deleted.');
    }
}
