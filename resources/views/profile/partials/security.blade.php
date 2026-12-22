{{-- Two-step sign-in and signed-in devices. Expects $user, $setup, $devices. --}}
<section id="security" class="scroll-mt-24">
    <div><h2 class="font-semibold">Two-step sign-in</h2><p class="mt-1 text-slate-500">After your password, you also type a code from an authenticator app on your phone, such as Google Authenticator, Microsoft Authenticator or 1Password. Someone who learns your password still cannot get in.</p></div>
    <div class="card p-5 sm:p-6">
        @if($user->hasTwoFactor())
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-success-50 text-success-600"><x-ui.icon name="shield-check" :size="20" /></span>
                    @php $left = count($user->two_factor_recovery_codes ?? []); @endphp
                    <div class="min-w-0"><p class="font-medium text-slate-900">On since {{ \Modules\Core\Support\LocalTime::at($user->two_factor_confirmed_at)->format('j M Y') }}</p>
                        <p @class(['text-[13px]', 'text-warning-600' => $left < 3, 'text-slate-500' => $left >= 3])>{{ $left }} recovery {{ Str::plural('code', $left) }} left</p></div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-dialog-open="recovery-codes-new">New recovery codes</button>
                    <button type="button" class="btn btn-danger-soft btn-sm" data-dialog-open="two-factor-off">Turn off</button>
                </div>
            </div>
            @if(session('recovery_codes'))
                @php $codes = implode("\n", $user->two_factor_recovery_codes ?? []); @endphp
                <div class="mt-5 rounded-card bg-warning-50 p-4 sm:p-5" x-data="{ copied: false }">
                    <p class="font-medium text-slate-900">Save these recovery codes now</p>
                    <p class="mt-0.5 text-[13px] text-slate-600">Each one signs you in once if you lose your phone. They are shown only this time.</p>
                    <ul class="mt-3 grid grid-cols-2 gap-x-6 gap-y-1 font-mono text-[15px] text-slate-900 sm:grid-cols-4">@foreach($user->two_factor_recovery_codes ?? [] as $code)<li>{{ $code }}</li>@endforeach</ul>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <button type="button" class="btn btn-secondary btn-sm" @click="navigator.clipboard.writeText(@js($codes)); copied = true"><x-ui.icon name="copy" :size="15" /><span x-text="copied ? 'Copied' : 'Copy'">Copy</span></button>
                        <a class="btn btn-secondary btn-sm" download="TripLedger-recovery-codes.txt" href="data:text/plain;charset=utf-8,{{ rawurlencode("TripLedger recovery codes\nEach code works once.\n\n{$codes}\n") }}"><x-ui.icon name="download" :size="15" />Download</a>
                    </div>
                </div>
            @endif
        @elseif($setup)
            <ol class="space-y-6">
                <li class="grid gap-5 2xl:grid-cols-[188px_minmax(0,1fr)] 2xl:items-center">
                    <div class="w-[188px] rounded-xl bg-white p-1 ring-1 ring-line [&_svg]:h-auto [&_svg]:w-full" role="img" aria-label="QR code that adds TripLedger to your authenticator app">{!! $setup['qr'] !!}</div>
                    <div class="min-w-0">
                        <p class="font-medium text-slate-900">1. Add TripLedger to your app</p>
                        <p class="mt-1 text-slate-600">Scan the code with your authenticator app. On this phone, <a href="{{ $setup['url'] }}" class="link">open the app directly</a>, or type this key:</p>
                        <p class="mt-2 select-all break-words rounded-lg bg-slate-50 px-3 py-2 font-mono text-[15px] tracking-wider text-slate-900">{{ $setup['secret'] }}</p>
                    </div>
                </li>
                <li>
                    <p class="font-medium text-slate-900">2. Enter the code it shows</p>
                    <form method="POST" action="{{ route('two-factor.confirm') }}" class="mt-3 flex flex-wrap items-start gap-3">
                        @csrf
                        <x-ui.input name="code" label="Six-digit code" bag="twoFactor" inputmode="numeric" pattern="[0-9 ]*" maxlength="7" autocomplete="one-time-code" placeholder="123 456" wrap="w-full max-w-[220px]" class="font-mono tracking-[0.2em]" required autofocus />
                        <button type="submit" class="btn btn-primary sm:mt-[26px]">Turn on</button>
                    </form>
                </li>
            </ol>
            <form method="POST" action="{{ route('two-factor.cancel') }}" class="mt-5 border-t border-line pt-4">@csrf @method('DELETE')<button type="submit" class="text-[13px] text-slate-500 hover:text-slate-800">Cancel setup</button></form>
        @else
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-500"><x-ui.icon name="shield" :size="20" /></span>
                    <div><p class="font-medium text-slate-900">Off</p><p class="text-[13px] text-slate-500">Takes about a minute to set up.</p></div>
                </div>
                <button type="button" class="btn btn-primary" data-dialog-open="two-factor-on">Turn on</button>
            </div>
        @endif
    </div>
</section>

<section>
    <div><h2 class="font-semibold">Signed-in devices</h2><p class="mt-1 text-slate-500">Browsers and phones where your account is open. If you don’t recognise one, sign out everywhere else and change your password.</p></div>
    <div class="card">
        @if($devices->isNotEmpty())
            <ul class="divide-y divide-line">
                @foreach($devices as $device)
                    <li class="flex items-center gap-3 px-5 py-3.5 sm:px-6">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-500"><x-ui.icon :name="$device->phone ? 'smartphone' : 'monitor'" :size="17" /></span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-medium text-slate-900">{{ $device->name }}</p>
                            <p class="truncate text-[13px] text-slate-500">{{ $device->ip }} · {{ $device->current ? 'This device' : 'Active '.$device->last->diffForHumans() }}</p>
                        </div>
                        @if($device->current)<x-ui.badge tone="success">You are here</x-ui.badge>@endif
                    </li>
                @endforeach
            </ul>
        @endif
        <div @class(['flex flex-wrap items-center justify-between gap-3 px-5 py-4 sm:px-6', 'border-t border-line' => $devices->isNotEmpty()])>
            <p class="min-w-0 flex-1 basis-60 text-[13px] text-slate-500">Also ends “Keep me signed in” on other devices.</p>
            <button type="button" class="btn btn-secondary btn-sm" data-dialog-open="sign-out-others"><x-ui.icon name="log-out" :size="15" />Sign out everywhere else</button>
        </div>
    </div>
</section>
