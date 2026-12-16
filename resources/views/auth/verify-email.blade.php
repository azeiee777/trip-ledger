<x-guest-layout title="Confirm your email" heading="Confirm your email" :description="'Open the link we sent to '.auth()->user()->email.' to start using TripLedger.'" :aside="false">
    @if(session('status') === 'verification-link-sent')<x-ui.alert tone="success" class="mb-5">A new link is on its way.</x-ui.alert>@endif
    <form method="POST" action="{{ route('verification.send') }}">@csrf<button type="submit" class="btn btn-primary btn-lg w-full">Send the link again</button></form>
    <p class="mt-4 text-slate-500">Nothing there? Check your spam folder, or <a href="{{ route('profile.edit') }}" class="link">correct your email address</a>.</p>
    <form method="POST" action="{{ route('logout') }}" class="mt-6 border-t border-line pt-5">@csrf<button type="submit" class="link">Sign out</button></form>
</x-guest-layout>
