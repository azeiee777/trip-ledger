<?php

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // AuthenticateSession ends other sessions when the password changes or
        // someone signs out everywhere else.
        $middleware->web(append: [AuthenticateSession::class, SecurityHeaders::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Mail goes out during the request (shared hosting has no queue worker),
        // so an SMTP outage should read as a message, not as a crash.
        $exceptions->render(function (TransportExceptionInterface $e, Request $request) {
            $message = 'We could not send the email just now. Please try again in a few minutes.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 503)
                : back()->withInput($request->except(['password', 'password_confirmation', 'current_password']))->with('error', $message);
        });
    })->create();
