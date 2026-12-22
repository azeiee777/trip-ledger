<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\TwoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Modules\Member\Services\PeopleDirectory;

/** The second step of signing in, after the password was right. */
class TwoFactorChallengeController extends Controller
{
    public const PENDING = 'login.two_factor';

    /** Minutes the password step stays valid. */
    private const VALID_FOR = 10;

    public function create(Request $request): View|RedirectResponse
    {
        return $this->pendingUser($request)
            ? view('auth.two-factor-challenge')
            : redirect()->route('login');
    }

    public function store(Request $request, TwoFactor $twoFactor, PeopleDirectory $directory): RedirectResponse
    {
        $request->validate([
            'code' => ['nullable', 'string', 'max:20'],
            'recovery_code' => ['nullable', 'string', 'max:40'],
        ]);

        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('login')->with('error', 'That took too long. Please sign in again.');
        }

        $key = 'two-factor:'.$user->id;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'code' => 'Too many tries. Wait '.RateLimiter::availableIn($key).' seconds and try again.',
            ]);
        }

        $ok = $request->filled('recovery_code')
            ? $twoFactor->useRecoveryCode($user, $request->string('recovery_code'))
            : $twoFactor->verify($user, $user->two_factor_secret, (string) $request->input('code'));

        if (! $ok) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages([
                $request->filled('recovery_code') ? 'recovery_code' : 'code' => $request->filled('recovery_code')
                    ? 'That recovery code is not valid or was already used.'
                    : 'That code is not right. Check the time on your phone and use the newest code.',
            ]);
        }

        RateLimiter::clear($key);
        $remember = (bool) $request->session()->pull(self::PENDING)['remember'];

        return AuthenticatedSessionController::signIn($request, $user, $remember, $directory);
    }

    private function pendingUser(Request $request): ?User
    {
        $pending = $request->session()->get(self::PENDING);

        if (! is_array($pending) || now()->timestamp - ($pending['at'] ?? 0) > self::VALID_FOR * 60) {
            $request->session()->forget(self::PENDING);

            return null;
        }

        $user = User::find($pending['id'] ?? 0);

        return $user?->hasTwoFactor() ? $user : null;
    }
}
