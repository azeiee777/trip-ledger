@foreach([
    ['two-factor-on', 'Turn on two-step sign-in', 'two-factor.enable', 'POST', 'twoFactorOn', 'Continue', 'btn-primary', null],
    ['two-factor-off', 'Turn off two-step sign-in?', 'two-factor.disable', 'DELETE', 'twoFactorOff', 'Turn off', 'btn-danger', 'Signing in will need only your password again.'],
    ['recovery-codes-new', 'Make new recovery codes?', 'two-factor.recovery-codes', 'POST', 'recoveryCodes', 'Make new codes', 'btn-primary', 'Your current recovery codes stop working.'],
    ['sign-out-others', 'Sign out everywhere else?', 'sessions.destroy-others', 'DELETE', 'devices', 'Sign out others', 'btn-primary', 'This browser stays signed in.'],
] as [$dialog, $title, $route, $method, $bag, $button, $tone, $note])
    <x-ui.dialog :id="$dialog" :title="$title" :open="$errors->getBag($bag)->has('password')">
        <form method="POST" action="{{ route($route) }}">
            @csrf @method($method)
            <div class="space-y-4 p-5">
                @if($note)<p class="text-slate-600">{{ $note }}</p>@endif
                <div><label for="{{ $dialog }}-password" class="label">Enter your password to confirm</label><x-ui.password name="password" :id="$dialog.'-password'" :bag="$bag" autocomplete="current-password" data-autofocus /></div>
            </div>
            <div class="flex justify-end gap-2 px-6 pb-6"><button type="button" class="btn btn-secondary" data-dialog-close>Cancel</button><button type="submit" class="btn {{ $tone }}">{{ $button }}</button></div>
        </form>
    </x-ui.dialog>
@endforeach
