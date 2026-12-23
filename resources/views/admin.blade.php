@use('Modules\Core\Support\LocalTime')
<x-app-layout title="Owner console">
    <x-ui.page-header title="Owner console" description="How TripLedger is growing and whether the server is healthy. Counts only, no one’s trips." />

    <dl class="card rise mb-5 grid grid-cols-2 divide-line-soft lg:grid-cols-4 lg:divide-x max-lg:[&>*:nth-child(n+3)]:border-t max-lg:[&>*:nth-child(odd)]:border-r">
        @foreach([
            ['Accounts', number_format($users['total']), '+'.$users['new_week'].' this week · +'.$users['new_month'].' in 30 days'],
            ['Active in 30 days', number_format($users['active_month']), $users['active_week'].' in the last 7 days'],
            ['Trips', number_format($trips['total']), '+'.$trips['new_month'].' in 30 days'],
            ['Money tracked', \Modules\Core\Support\Money::format($money['tracked']), number_format($money['expenses']).' expenses'],
        ] as [$label, $value, $note])
            <div class="p-4 sm:p-5"><dt class="text-[13px] text-slate-500">{{ $label }}</dt><dd class="figure mt-1 text-xl sm:text-[26px]">{{ $value }}</dd><dd class="mt-1 text-[13px] text-slate-500">{{ $note }}</dd></div>
        @endforeach
    </dl>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
        <section class="card">
            <div class="card-head"><h2 class="card-title">Sign-ups per week</h2><p class="card-note">Last 12 weeks</p></div>
            @php $max = max(1, max(array_column($weeks, 'value'))); @endphp
            <div class="px-5 pb-5 pt-2 sm:px-6">
                <ol class="flex h-44 items-end gap-1.5 sm:gap-2" aria-label="Sign-ups per week">
                    @foreach($weeks as $week)
                        <li class="group relative flex h-full flex-1 flex-col justify-end" title="Week of {{ $week['label'] }}: {{ $week['value'] }}">
                            @if($week['value'] && ($loop->last || $week['value'] === $max))<span class="tnum mb-1 text-center text-[11px] text-slate-500">{{ $week['value'] }}</span>@endif
                            <span class="block rounded-t-[4px] bg-accent-600 transition-colors group-hover:bg-accent-700" style="height: {{ $week['value'] ? max(3, $week['value'] / $max * 100) : 0 }}%"></span>
                            <span class="sr-only">Week of {{ $week['label'] }}: {{ $week['value'] }} sign-ups</span>
                        </li>
                    @endforeach
                </ol>
                <div class="mt-2 flex justify-between border-t border-line pt-2 text-[11px] text-slate-500"><span>{{ $weeks[0]['label'] }}</span><span>{{ end($weeks)['label'] }}</span></div>
            </div>
        </section>

        <section class="card">
            <div class="card-head"><h2 class="card-title">Use</h2></div>
            <dl class="divide-y divide-line-soft px-5 pb-2 sm:px-6">
                @foreach([
                    ['Confirmed email', $users['verified'].' of '.$users['total']],
                    ['Two-step sign-in on', $users['two_factor']],
                    ['People in address books', number_format($trips['people'])],
                    ['Sample trips tried', number_format($trips['samples'])],
                    ['Trips ongoing / upcoming / done', ($trips['by_status']['ongoing'] ?? 0).' / '.($trips['by_status']['upcoming'] ?? 0).' / '.(($trips['by_status']['completed'] ?? 0) + ($trips['by_status']['archived'] ?? 0))],
                    ['Expenses in the last 30 days', number_format($money['expenses_month'])],
                    ['Expenses with a receipt', number_format($money['receipts'])],
                    ['Payments recorded', number_format($money['payments']).' · '.\Modules\Core\Support\Money::format($money['settled'])],
                ] as [$label, $value])
                    <div class="flex items-baseline justify-between gap-4 py-2.5"><dt class="min-w-0 text-slate-600">{{ $label }}</dt><dd class="tnum shrink-0 whitespace-nowrap text-right font-medium text-slate-900">{{ $value }}</dd></div>
                @endforeach
            </dl>
        </section>

        <section class="card">
            <div class="card-head"><h2 class="card-title">Newest accounts</h2></div>
            <ul class="divide-y divide-line-soft">
                @foreach($recent as $account)
                    <li class="flex items-center gap-3 px-5 py-3 sm:px-6">
                        <x-ui.avatar :name="$account->name" :size="32" />
                        <div class="min-w-0 flex-1"><p class="truncate font-medium text-slate-900">{{ $account->name }}</p><p class="text-[13px] text-slate-500">#{{ $account->id }} · joined {{ LocalTime::at($account->created_at)->format('j M Y') }} · {{ $account->trips_count }} {{ Str::plural('trip', $account->trips_count) }}</p></div>
                        @unless($account->email_verified_at)<x-ui.badge tone="warning">Unconfirmed</x-ui.badge>@endunless
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="card">
            <div class="card-head"><h2 class="card-title">Server health</h2><button type="button" class="btn btn-secondary btn-sm" data-dialog-open="download-backup"><x-ui.icon name="download" :size="15" />Download backup</button></div>
            <ul class="divide-y divide-line-soft">
                @foreach($health as [$label, $value, $ok])
                    <li class="flex items-center gap-3 px-5 py-3 sm:px-6">
                        <span @class(['flex size-6 shrink-0 items-center justify-center rounded-full', 'bg-success-50 text-success-600' => $ok, 'bg-warning-50 text-warning-600' => ! $ok])><x-ui.icon :name="$ok ? 'check' : 'triangle-alert'" :size="13" /></span>
                        <span class="flex-1 text-slate-600">{{ $label }}</span>
                        <span class="text-right font-medium text-slate-900">{{ $value }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>

    <x-ui.dialog id="download-backup" title="Download the latest backup" :open="$errors->getBag('backup')->any()">
        <form method="POST" action="{{ route('admin.backup') }}">
            @csrf
            <div class="space-y-4 p-5">
                <p class="text-slate-600">Backups are kept on the same server as the site. Save a copy somewhere else now and then, in case the server itself is lost.</p>
                <p class="text-slate-600">The file holds everyone’s data, so keep it private. Receipt photos are not in it.</p>
                <div><label for="backup-password" class="label">Enter your password to confirm</label><x-ui.password name="password" id="backup-password" bag="backup" autocomplete="current-password" data-autofocus /></div>
            </div>
            <div class="flex justify-end gap-2 px-6 pb-6"><button type="button" class="btn btn-secondary" data-dialog-close>Cancel</button><button type="submit" class="btn btn-primary">Download</button></div>
        </form>
    </x-ui.dialog>
</x-app-layout>
