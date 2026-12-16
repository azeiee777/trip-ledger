<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Modules\Trip\Models\TripMember;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        Auth::login($user);

        $request->session()->regenerate();

        // Sends the verification email. The account exists at this point, so a mail
        // outage must not turn into an error page: the next screen can resend it.
        try {
            event(new Registered($user));
        } catch (TransportExceptionInterface $e) {
            report($e);
        }

        // Link any trip invites sent to this email before the account existed
        TripMember::where('invite_email', $user->email)
            ->whereNull('user_id')
            ->update(['user_id' => $user->id]);

        $request->session()->forget('invited_email');

        // Back to the trip invite link that led here, if there was one
        return redirect()->intended(route('dashboard', absolute: false));
    }
}
