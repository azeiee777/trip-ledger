<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Modules\Member\Services\PeopleDirectory;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request, PeopleDirectory $directory): RedirectResponse
    {
        $user = $request->authenticate();

        if ($user->hasTwoFactor()) {
            // Not signed in until the code is checked
            $request->session()->put(TwoFactorChallengeController::PENDING, [
                'id' => $user->id,
                'remember' => $request->boolean('remember'),
                'at' => now()->timestamp,
            ]);

            return redirect()->route('two-factor.challenge');
        }

        return self::signIn($request, $user, $request->boolean('remember'), $directory);
    }

    /** Signs the user in once every check has passed. */
    public static function signIn(Request $request, User $user, bool $remember, PeopleDirectory $directory): RedirectResponse
    {
        Auth::guard('web')->login($user, $remember);
        $request->session()->regenerate();

        if ($user->hasVerifiedEmail()) {
            $directory->claimInvites($user);
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
