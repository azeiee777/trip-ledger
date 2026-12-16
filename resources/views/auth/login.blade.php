<x-guest-layout title="Sign in" heading="Welcome back" description="Sign in to your trips.">
    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf
        <x-ui.input name="email" type="email" label="Email" :value="session('login_prefill_email') ?? session('invited_email')" autocomplete="username" required autofocus />
        <div>
            <div class="mb-1.5 flex items-center justify-between"><label for="password" class="text-[13px] font-medium text-slate-700">Password</label><a href="{{ route('password.request') }}" class="link text-[13px]">Forgot password?</a></div>
            <x-ui.password name="password" autocomplete="current-password" />
        </div>
        <label class="flex cursor-pointer items-center gap-2.5 text-slate-600"><input type="checkbox" name="remember" class="checkbox" @checked(old('remember'))>Keep me signed in</label>
        <button type="submit" class="btn btn-primary btn-lg w-full">Sign in</button>
    </form>
    <p class="mt-6 text-center text-slate-500">New to TripLedger? <a href="{{ route('register') }}" class="link">Create an account</a></p>
</x-guest-layout>
