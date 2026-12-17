<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
    public function edit(Request $request, PeopleDirectory $directory): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
            'person' => $directory->forUser($request->user()),
            'ownedTrips' => $request->user()->trips()->count(),
        ]);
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
            ])->save();

            $user->delete();
        });

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/')->with('status', 'Your account has been deleted.');
    }
}
