<x-guest-layout title="Choose a new password" heading="Choose a new password">
    <form method="POST" action="{{ route('password.store') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-ui.input name="email" type="email" label="Email" :value="$request->email" autocomplete="username" required />
        <div><label for="password" class="label">New password</label><x-ui.password name="password" autocomplete="new-password" minlength="8" placeholder="8+ characters, letters and numbers" autofocus /></div>
        <div><label for="password_confirmation" class="label">Repeat new password</label><x-ui.password name="password_confirmation" autocomplete="new-password" /></div>
        <button type="submit" class="btn btn-primary btn-lg w-full">Save password</button>
    </form>
</x-guest-layout>
