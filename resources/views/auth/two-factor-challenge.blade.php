<x-guest-layout title="Two-step sign-in" heading="Enter your code" description="Open your authenticator app and type the six-digit code for TripLedger.">
    <div x-data="{ recovery: {{ $errors->has('recovery_code') ? 'true' : 'false' }} }">
        <form method="POST" action="{{ route('two-factor.challenge') }}" class="space-y-5" x-show="! recovery">
            @csrf
            <x-ui.input name="code" label="Code" inputmode="numeric" pattern="[0-9 ]*" maxlength="7" autocomplete="one-time-code" placeholder="123 456" class="text-center font-mono text-lg tracking-[0.3em]" x-bind:disabled="recovery" required autofocus />
            <button type="submit" class="btn btn-primary btn-lg w-full">Continue</button>
        </form>
        <form method="POST" action="{{ route('two-factor.challenge') }}" class="space-y-5" x-show="recovery" x-cloak>
            @csrf
            <x-ui.input name="recovery_code" label="Recovery code" autocomplete="off" placeholder="abcde-12345" class="font-mono" x-bind:disabled="! recovery" required />
            <button type="submit" class="btn btn-primary btn-lg w-full">Continue</button>
        </form>
        <p class="mt-6 text-center text-slate-500">
            <button type="button" class="link" x-show="! recovery" @click="recovery = true; $nextTick(() => document.getElementById('recovery_code').focus())">Lost your phone? Use a recovery code</button>
            <button type="button" class="link" x-show="recovery" x-cloak @click="recovery = false; $nextTick(() => document.getElementById('code').focus())">Use the code from your app</button>
        </p>
        <p class="mt-3 text-center"><a href="{{ route('login') }}" class="text-[13px] text-slate-500 hover:text-slate-800">Back to sign in</a></p>
    </div>
</x-guest-layout>
