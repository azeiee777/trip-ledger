<x-guest-layout title="Join a trip" :aside="false" heading="Join {{ $showTripName ? $trip->name : 'your trip' }}" description="Enter the email you were invited with and the 6-digit code from the invite.">
    <form method="POST" action="{{ route('trips.otp.verify', $trip) }}" class="space-y-5">
        @csrf
        <x-ui.input name="email" type="email" label="Email" :value="auth()->user()?->email" autocomplete="email" required :autofocus="! old('email')" />
        <x-ui.input name="otp" label="Code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" title="6 digits" class="tnum !h-12 text-center !text-xl font-semibold tracking-[0.3em]" hint="Codes work for 7 days. The trip organiser can send a new one." required />
        <button type="submit" class="btn btn-primary btn-lg w-full">Join trip</button>
    </form>
    @guest<p class="mt-6 text-center text-slate-500">Already have an account? <a href="{{ route('login') }}" class="link">Sign in</a> to find the invite on your dashboard.</p>@endguest
</x-guest-layout>
