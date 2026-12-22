<x-guest-layout title="Create account" heading="Create your account" description="Free to use. Takes less than a minute.">
    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf
        <x-ui.input name="name" label="Full name" autocomplete="name" maxlength="255" hint="Your travel group sees this name." required autofocus />
        <x-ui.input name="email" type="email" label="Email" :value="session('prefill_email') ?? session('invited_email')" autocomplete="username" maxlength="255" :hint="session('invited_email') ? 'Keep the address you were invited with so the trip shows up.' : 'We send a link to confirm it.'" required />
        <div><label for="password" class="label">Password</label><x-ui.password name="password" autocomplete="new-password" minlength="8" placeholder="8+ characters, letters and numbers" /></div>
        <div><label for="password_confirmation" class="label">Repeat password</label><x-ui.password name="password_confirmation" autocomplete="new-password" /></div>
        <button type="submit" class="btn btn-primary btn-lg w-full">Create account</button>
    </form>
    <p class="mt-6 text-center text-slate-500">Already have an account? <a href="{{ route('login') }}" class="link">Sign in</a></p>
</x-guest-layout>
