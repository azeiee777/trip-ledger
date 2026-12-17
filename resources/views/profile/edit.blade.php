<x-app-layout title="Account settings">
    <x-ui.page-header title="Account settings" />
    @unless($user->hasVerifiedEmail())
        <x-ui.alert tone="warning" class="mb-5" title="Confirm your email address">
            {{ session('status') === 'verification-link-sent' ? 'A new link is on its way to '.$user->email.'.' : 'Open the link we sent to '.$user->email.' to use your trips.' }}
            <x-slot:action><form method="POST" action="{{ route('verification.send') }}">@csrf<button type="submit" class="btn btn-secondary btn-sm">Send again</button></form></x-slot:action>
        </x-ui.alert>
    @endunless

    <div class="divide-y divide-line [&>section]:grid [&>section]:gap-x-10 [&>section]:gap-y-5 [&>section]:py-8 first:[&>section]:pt-2 lg:[&>section]:grid-cols-[260px_minmax(0,1fr)]">
        <section>
            <div><h2 class="font-semibold">Profile</h2><p class="mt-1 text-slate-500">Your name is shown to everyone you travel with. Trip organisers also see your email, phone and UPI ID, and people who owe you can pay to that UPI ID.</p></div>
            <form method="POST" action="{{ route('profile.update') }}" class="card">
                @csrf @method('PATCH')
                <div class="space-y-5 p-5 sm:p-6">
                    <x-ui.input name="name" label="Full name" :value="$user->name" autocomplete="name" maxlength="255" required />
                    <x-ui.input name="email" type="email" label="Email" :value="$user->email" autocomplete="username" maxlength="255" hint="If you change it, you need to confirm the new address." required />
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <x-ui.input name="phone" type="tel" label="Phone" :value="$user->phone" autocomplete="tel" maxlength="20" optional />
                        <x-ui.input name="upi_id" label="UPI ID" :value="$user->upi_id" placeholder="name@bank" maxlength="100" hint="Friends can pay you in one tap." optional />
                    </div>
                </div>
                <div class="flex justify-end border-t border-line-soft px-5 py-4 sm:px-6"><button type="submit" class="btn btn-primary">Save profile</button></div>
            </form>
        </section>

        <section>
            <div><h2 class="font-semibold">Password</h2><p class="mt-1 text-slate-500">Use a long password you don’t use anywhere else.</p></div>
            <form method="POST" action="{{ route('password.update') }}" class="card">
                @csrf @method('PUT')
                <div class="space-y-5 p-5 sm:p-6">
                    <div><label for="current_password" class="label">Current password</label><x-ui.password name="current_password" bag="updatePassword" autocomplete="current-password" /></div>
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div><label for="new_password" class="label">New password</label><x-ui.password name="password" id="new_password" bag="updatePassword" autocomplete="new-password" minlength="8" /></div>
                        <div><label for="password_confirmation" class="label">Repeat new password</label><x-ui.password name="password_confirmation" bag="updatePassword" autocomplete="new-password" /></div>
                    </div>
                </div>
                <div class="flex justify-end border-t border-line-soft px-5 py-4 sm:px-6"><button type="submit" class="btn btn-primary">Change password</button></div>
            </form>
        </section>

        <section>
            <div><h2 class="font-semibold">Delete account</h2><p class="mt-1 text-slate-500">This cannot be undone.</p></div>
            <div class="card flex flex-wrap items-center justify-between gap-4 p-5 sm:p-6">
                <p class="min-w-0 flex-1 basis-72">Your email, phone and UPI ID are erased and you lose access to every trip. Shared expenses stay on those trips under your name, so other people’s balances remain correct.</p>
                <button type="button" class="btn btn-danger-soft" data-dialog-open="delete-account"><x-ui.icon name="trash-2" :size="16" />Delete account</button>
            </div>
        </section>
    </div>

    <x-ui.dialog id="delete-account" title="Delete your account?" :open="$errors->userDeletion->any()">
        <form method="POST" action="{{ route('profile.destroy') }}">
            @csrf @method('DELETE')
            <div class="space-y-4 p-5">
                @if($ownedTrips)<x-ui.alert tone="warning">You organise {{ $ownedTrips }} {{ Str::plural('trip', $ownedTrips) }}. Other members can still open {{ $ownedTrips === 1 ? 'it' : 'them' }}, but nobody can approve expenses or change the trip after you leave.</x-ui.alert>@endif
                <div><label for="delete_password" class="label">Enter your password to confirm</label><x-ui.password name="password" id="delete_password" bag="userDeletion" autocomplete="current-password" data-autofocus /></div>
            </div>
            <div class="flex justify-end gap-2 border-t border-line-soft px-5 py-4"><button type="button" class="btn btn-secondary" data-dialog-close>Keep account</button><button type="submit" class="btn btn-danger">Delete account</button></div>
        </form>
    </x-ui.dialog>
</x-app-layout>
