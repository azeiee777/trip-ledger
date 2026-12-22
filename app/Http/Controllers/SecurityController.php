<?php

namespace App\Http\Controllers;

use App\Support\TwoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Two-step sign-in and signed-in devices, from the account page. */
class SecurityController extends Controller
{
    /** Starts setup: a new secret that only counts once a code from it is entered. */
    public function enable(Request $request, TwoFactor $twoFactor): RedirectResponse
    {
        $request->validateWithBag('twoFactorOn', ['password' => ['required', 'current_password']]);

        $request->user()->forceFill([
            'two_factor_secret' => $twoFactor->newSecret(),
            'two_factor_recovery_codes' => $twoFactor->newRecoveryCodes(),
            'two_factor_confirmed_at' => null,
        ])->save();

        return redirect()->to(route('profile.edit').'#security');
    }

    public function confirm(Request $request, TwoFactor $twoFactor): RedirectResponse
    {
        $request->validateWithBag('twoFactor', ['code' => ['required', 'string', 'max:20']]);
        $user = $request->user();

        if (! $user->two_factor_secret || $user->two_factor_confirmed_at) {
            return redirect()->to(route('profile.edit').'#security');
        }

        if (! $twoFactor->verify($user, $user->two_factor_secret, $request->string('code'))) {
            return back()->withErrors(['code' => 'That code is not right. Use the newest code in the app.'], 'twoFactor');
        }

        $user->forceFill(['two_factor_confirmed_at' => now()])->save();

        return redirect()->to(route('profile.edit').'#security')
            ->with('success', 'Two-step sign-in is on.')
            ->with('recovery_codes', true);
    }

    public function cancel(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->two_factor_confirmed_at) {
            $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null])->save();
        }

        return redirect()->to(route('profile.edit').'#security');
    }

    public function disable(Request $request): RedirectResponse
    {
        $request->validateWithBag('twoFactorOff', ['password' => ['required', 'current_password']]);

        $request->user()->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        return redirect()->to(route('profile.edit').'#security')->with('success', 'Two-step sign-in is off.');
    }

    public function recoveryCodes(Request $request, TwoFactor $twoFactor): RedirectResponse
    {
        $request->validateWithBag('recoveryCodes', ['password' => ['required', 'current_password']]);
        abort_unless($request->user()->hasTwoFactor(), 404);

        $request->user()->forceFill(['two_factor_recovery_codes' => $twoFactor->newRecoveryCodes()])->save();

        return redirect()->to(route('profile.edit').'#security')
            ->with('success', 'New recovery codes are ready. The old ones no longer work.')
            ->with('recovery_codes', true);
    }

    /** Signs out every other browser and phone, including "keep me signed in". */
    public function signOutOthers(Request $request): RedirectResponse
    {
        $request->validateWithBag('devices', ['password' => ['required', 'current_password']]);

        // A new remember token ends "keep me signed in" elsewhere; this browser
        // gets a fresh cookie from logoutOtherDevices below.
        $request->user()->forceFill(['remember_token' => Str::random(60)])->saveQuietly();
        Auth::logoutOtherDevices($request->string('password'));

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))
                ->where('user_id', $request->user()->getAuthIdentifier())
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        return redirect()->to(route('profile.edit').'#security')->with('success', 'You are signed out everywhere else.');
    }
}
