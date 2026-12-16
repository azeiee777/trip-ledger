<x-guest-layout title="Reset password" heading="Forgot your password?" description="Enter your email and we’ll send a link to choose a new one.">
    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf
        <x-ui.input name="email" type="email" label="Email" autocomplete="username" required autofocus />
        <button type="submit" class="btn btn-primary btn-lg w-full">Send reset link</button>
    </form>
    <p class="mt-6 text-center"><a href="{{ route('login') }}" class="link">Back to sign in</a></p>
</x-guest-layout>
