@php
$me = $currentMember ? $ledger->get($currentMember->id) : null;
$people = $ledger->where('member.is_active', true)->count();
$steps = $isAdmin ? [
    ['Add the people travelling', $trip->member_count > 1, route('trips.show', ['trip' => $trip, 'tab' => 'members']), 'Add people'],
    ['Record the first expense', $expenseCount > 0, route('trips.show', ['trip' => $trip, 'tab' => 'expenses', 'add' => 1]), 'Add expense'],
    ['Settle up when you’re back', $hasPlan, route('trips.show', ['trip' => $trip, 'tab' => 'settlement']), 'Settle up'],
] : [];
$setup = $isAdmin && ! ($steps[0][1] && $steps[1][1]);
@endphp

@if($setup)
    <section class="card mb-5">
        <div class="card-head"><h2 class="card-title">Get this trip going</h2></div>
        <ol class="divide-y divide-line-soft">
            @foreach($steps as [$label, $done, $url, $action])
                <li class="flex items-center gap-3 px-5 py-3">
                    @if($done)<span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-success-500 text-white"><x-ui.icon name="check" :size="14" /></span>
                    @else<span class="tnum flex h-6 w-6 shrink-0 items-center justify-center rounded-full border border-line-strong text-xs font-medium text-slate-500">{{ $loop->iteration }}</span>@endif
                    <span @class(['flex-1', 'font-medium text-slate-900' => ! $done, 'text-slate-400' => $done])>{{ $label }}</span>
                    @if(! $done && ! $loop->last)<a href="{{ $url }}" class="btn btn-secondary btn-sm">{{ $action }}</a>@endif
                </li>
            @endforeach
        </ol>
    </section>
@endif

<dl class="card rise mb-5 grid grid-cols-2 divide-line-soft max-lg:[&>*:nth-child(n+3)]:border-t max-lg:[&>*:nth-child(odd)]:border-r lg:grid-cols-4 lg:divide-x">
    <div class="p-4 sm:p-5"><dt class="text-[13px] text-slate-500">Group spend</dt><dd class="mt-1"><x-ui.money :value="$trip->total_spend" count class="figure text-xl sm:text-[26px]" /></dd><dd class="mt-1 text-[13px] text-slate-500">{{ $expenseCount }} {{ Str::plural('expense', $expenseCount) }}</dd></div>
    <div class="p-4 sm:p-5"><dt class="text-[13px] text-slate-500">Average per person</dt><dd class="mt-1"><x-ui.money :value="$people ? $trip->total_spend / $people : 0" count class="figure text-xl sm:text-[26px]" /></dd><dd class="mt-1 text-[13px] text-slate-500">{{ $people }} {{ Str::plural('person', $people) }}</dd></div>
    <div class="p-4 sm:p-5"><dt class="text-[13px] text-slate-500">Your share</dt><dd class="mt-1"><x-ui.money :value="$me?->share ?? 0" count class="figure text-xl sm:text-[26px]" /></dd><dd class="mt-1 text-[13px] text-slate-500">You paid @money($me?->paid ?? 0)</dd></div>
    <div class="p-4 sm:p-5"><dt class="text-[13px] text-slate-500">Your balance</dt><dd class="mt-1"><x-ui.money :value="$me?->net ?? 0" :class="'figure text-xl sm:text-[26px]'.(($me?->net ?? 0) > 0 ? ' !text-success-600' : (($me?->net ?? 0) < 0 ? ' !text-danger-600' : ''))" count signed /></dd><dd class="mt-1 text-[13px] text-slate-500">{{ ! $me || $me->net == 0 ? 'Nothing due' : ($me->net > 0 ? 'You get this back' : 'You owe this') }}</dd></div>
</dl>

<section class="card rise mb-5" style="--i:1">
    <div class="card-head"><h2 class="card-title">Balances</h2><a href="{{ route('trips.show', ['trip' => $trip, 'tab' => 'settlement']) }}" class="link text-[13px]">Settle up</a></div>
    @include('trip::partials.ledger', ['you' => $currentMember])
</section>

<div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
    <section class="card">
        <div class="card-head"><h2 class="card-title">Spend by category</h2></div>
        <div class="px-5 py-4">
            <x-ui.bars empty="Categories appear once expenses are approved." :items="$categorySpend->map(fn ($c) => ['label' => $c['name'], 'value' => $c['total'], 'url' => $c['id'] ? route('trips.show', ['trip' => $trip, 'tab' => 'expenses', 'category' => $c['id']]) : null])" />
        </div>
    </section>
    <section class="card">
        <div class="card-head"><h2 class="card-title">Recent expenses</h2>@if($recentExpenses->isNotEmpty())<a href="{{ route('trips.show', ['trip' => $trip, 'tab' => 'expenses']) }}" class="link text-[13px]">View all</a>@endif</div>
        @include('expense::partials.compact-list', ['expenses' => $recentExpenses, 'withTrip' => false])
    </section>
</div>

@if($trip->description)
    <section class="card mt-5 p-5"><h2 class="card-title mb-1.5">Notes</h2><p class="max-w-prose whitespace-pre-line leading-relaxed">{{ $trip->description }}</p></section>
@endif
