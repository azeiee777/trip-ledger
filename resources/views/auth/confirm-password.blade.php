<x-guest-layout title="Confirm password" heading="Confirm it’s you" description="Enter your password to continue." :aside="false">
    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
        @csrf
        <div><label for="password" class="label">Password</label><x-ui.password name="password" autocomplete="current-password" autofocus /></div>
        <button type="submit" class="btn btn-primary btn-lg w-full">Continue</button>
    </form>
</x-guest-layout>
