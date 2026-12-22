@use('Modules\Trip\Models\Trip')
@php
$hour = \Modules\Core\Support\LocalTime::now()->hour;
$greeting = match (true) { $hour < 5 => 'Still up', $hour < 12 => 'Good morning', $hour < 17 => 'Good afternoon', default => 'Good evening' };
$net = round($owedToYou - $youOwe, 2);
$sum = max(0.01, $owedToYou + $youOwe);
$spotlight = $activeTrips->first();
$next = $activeTrips->slice(1);
@endphp
<x-app-layout title="Dashboard">
    {{-- Invites wait at the very top: they block everything else on that trip --}}
    @foreach($invitations as $invite)
        <div class="card rise mb-4 flex flex-wrap items-center gap-x-4 gap-y-3 p-3 pr-5">
            <x-trip.cover :trip="$invite->trip" :travels="false" class="h-14 w-20 shrink-0 rounded-[12px]" />
            <p class="min-w-0 flex-1 basis-56"><span class="font-medium text-slate-900">{{ $invite->trip->owner?->name ?? 'Someone' }}</span> invited you to <span class="font-medium text-slate-900">{{ $invite->trip->name }}</span></p>
            <div class="flex gap-2">
                <form method="POST" action="{{ route('invitations.decline', $invite) }}" data-confirm="Decline this invite?" data-confirm-body="The organiser can invite you again later." data-confirm-action="Decline">@csrf<button type="submit" class="btn btn-ghost btn-sm">Decline</button></form>
                <form method="POST" action="{{ route('invitations.accept', $invite) }}">@csrf<button type="submit" class="btn btn-primary btn-sm">Join trip</button></form>
            </div>
        </div>
    @endforeach

    @if($tripCounts['total'] === 0)
        <section class="panel rise grid min-h-[440px] place-items-center px-6 py-14 text-center">
            <div class="contours drift absolute inset-0 opacity-[0.07]" aria-hidden="true"></div>
            <div class="relative max-w-md">
                <h1 class="text-[34px] leading-tight !text-white sm:text-[44px]">{{ $greeting }}, {{ Str::before(auth()->user()->name, ' ') }}</h1>
                <p class="mt-3 text-base">Create a trip, bring the people you travel with, and TripLedger keeps track of who paid and who owes.</p>
                <div class="mt-7 flex flex-wrap justify-center gap-3">
                    <a href="{{ route('trips.create') }}" class="btn btn-on-navy btn-lg"><x-ui.icon name="plus" :size="18" />Plan your first trip</a>
                    <form method="POST" action="{{ route('trips.sample') }}">@csrf<button type="submit" class="btn btn-glass btn-lg"><x-ui.icon name="sparkles" :size="18" />Try a sample trip</button></form>
                </div>
                <p class="mt-4 text-[13px] text-white/70">The sample has four friends, six expenses and a payment plan. Delete it whenever you like.</p>
            </div>
        </section>
    @else

    {{-- Where you stand, and with whom --}}
    <section class="panel rise mb-5 p-6 sm:p-8">
        <div class="contours drift absolute inset-0 opacity-[0.07]" aria-hidden="true"></div>
        <div class="relative grid grid-cols-1 gap-x-12 gap-y-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,380px)]">
            <div class="flex flex-col">
                <h1 class="text-[22px] !text-white">{{ $greeting }}, {{ Str::before(auth()->user()->name, ' ') }}</h1>
                <div class="mt-auto pt-8">
                    <p>{{ $net > 0 ? 'Overall, you get back' : ($net < 0 ? 'Overall, you owe' : 'Your balance') }}</p>
                    <p class="mt-1.5"><x-ui.money :value="abs($net)" count class="figure !text-white text-[46px] leading-none sm:text-[68px]" /></p>
                    @if($owedToYou + $youOwe > 0)
                        <div class="mt-7 flex h-2.5 max-w-lg gap-1" aria-hidden="true">
                            @if($youOwe > 0)<span class="grow-x rounded-full bg-[#FF7A7F]" style="width:{{ $youOwe / $sum * 100 }}%"></span>@endif
                            @if($owedToYou > 0)<span class="grow-x flex-1 rounded-full bg-[#4FE3A1]" style="--i:4"></span>@endif
                        </div>
                        <dl class="mt-3 flex max-w-lg justify-between gap-6 text-[13px]">
                            <div><dt>You owe</dt><dd><x-ui.money :value="$youOwe" class="tnum text-base font-medium text-white" /></dd></div>
                            <div class="text-right"><dt>Owed to you</dt><dd><x-ui.money :value="$owedToYou" class="tnum text-base font-medium text-white" /></dd></div>
                        </dl>
                    @endif
                </div>
            </div>

            <div class="rounded-[20px] bg-white/[0.07] p-2">
                @if($dues->isNotEmpty())
                    <div class="flex items-center justify-between px-4 pb-1 pt-3"><h2 class="text-base !text-white">Settle next</h2><a href="{{ route('people.index') }}" class="rounded text-[13px] font-medium text-white/80 hover:text-white">Everyone</a></div>
                    <ul>
                        @foreach($dues->take(4) as $due)
                            <li class="rise" style="--i:{{ $loop->index + 3 }}"><a href="{{ route('people.show', $due->person_id) }}" class="flex items-center gap-3 rounded-[14px] px-3 py-2.5 transition-colors hover:bg-white/10">
                                <x-ui.avatar :name="$due->name" :size="38" :style="'view-transition-name:person-'.$due->person_id" />
                                <span class="min-w-0 flex-1"><span class="block truncate font-medium text-white">{{ $due->name }}</span><span class="block text-[13px]">{{ $due->amount > 0 ? 'owes you' : 'you owe' }}</span></span>
                                <x-ui.money :value="abs($due->amount)" :class="'tnum font-medium '.($due->amount > 0 ? 'text-[#4FE3A1]' : 'text-[#FF9A9D]')" />
                            </a></li>
                        @endforeach
                    </ul>
                @else
                    <div class="flex h-full min-h-[210px] flex-col items-center justify-center gap-4 px-6 py-6 text-center">
                        <span class="stack flex">@foreach($partners as $partner)<a href="{{ route('people.show', $partner->person_id) }}" @class(['rounded-full ring-[3px] ring-navy-800', '-ml-3' => ! $loop->first]) title="{{ $partner->person->name }}"><x-ui.avatar :name="$partner->person->name" :size="48" /></a>@endforeach</span>
                        <p>{{ $net == 0 ? 'Nobody is waiting for a payment.' : 'Create a payment plan on a trip to see who pays whom.' }}</p>
                        <a href="{{ $net == 0 ? route('people.index') : route('settlements.index') }}" class="btn btn-glass btn-sm">{{ $net == 0 ? 'Your people' : 'Open settlements' }}</a>
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- The trip you are on, and what is coming --}}
    @if($spotlight)
        @php
            $today = \Modules\Core\Support\LocalTime::now()->startOfDay();
            $start = $spotlight->start_date?->toImmutable()->shiftTimezone($today->timezone);
            $end = $spotlight->end_date?->toImmutable()->shiftTimezone($today->timezone) ?? $start;
            $days = $start ? (int) $start->diffInDays($end) + 1 : null;
            $day = $start && $today->betweenIncluded($start, $end) ? (int) $start->diffInDays($today) + 1 : null;
            $until = $start && $today->lt($start) ? (int) $today->diffInDays($start) : null;
        @endphp
        <div @class(['mb-5 grid grid-cols-1 gap-5', 'lg:grid-cols-[minmax(0,1fr)_320px]' => $next->isNotEmpty()])>
            <a href="{{ route('trips.show', $spotlight) }}" class="rise card-link group block rounded-[24px]" style="--i:1">
                <x-trip.cover :trip="$spotlight" live class="h-full rounded-[24px]">
                    <div class="relative flex h-full min-h-[270px] flex-col justify-between bg-gradient-to-t from-navy-950/80 via-navy-950/25 to-transparent p-6 sm:p-7">
                        <x-ui.badge :tone="Trip::STATUSES[$spotlight->status]['tone']" :dot="$spotlight->status === 'ongoing'" class="!bg-white/90 self-start backdrop-blur">{{ $day ? "Day {$day} of {$days}" : ($until ? "In {$until} ".Str::plural('day', $until) : Trip::STATUSES[$spotlight->status]['label']) }}</x-ui.badge>
                        <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-4">
                            <div class="min-w-0">
                                <h2 class="text-[30px] leading-[1.1] !text-white sm:text-[36px]">{{ $spotlight->name }}</h2>
                                <p class="mt-1.5 text-white/85">{{ collect([$spotlight->destination, $spotlight->date_range])->filter()->implode(' · ') }}</p>
                            </div>
                            <div class="flex items-center gap-5">
                                <span><span class="block text-[13px] text-white/75">Spent so far</span><x-ui.money :value="$spotlight->total_spend" class="figure !text-white text-2xl" /></span>
                                <x-ui.avatar-stack :names="$spotlight->activeMembers->map->display_name" :size="34" />
                            </div>
                        </div>
                        @if($day)<span class="absolute inset-x-0 bottom-0 h-1.5 bg-white/20" aria-hidden="true"><span class="grow-x block h-full bg-white" style="width:{{ $day / $days * 100 }}%"></span></span>@endif
                    </div>
                </x-trip.cover>
            </a>
            @if($next->isNotEmpty())
                <section class="card rise flex flex-col p-2" style="--i:2">
                    <div class="flex items-center justify-between px-3 pb-2 pt-3"><h2 class="card-title">Also active</h2><a href="{{ route('trips.index', ['status' => 'active']) }}" class="link text-[13px]">All trips</a></div>
                    <ul>
                        @foreach($next as $trip)
                            <li><a href="{{ route('trips.show', $trip) }}" class="group flex items-center gap-3.5 rounded-[14px] p-2 transition-colors hover:bg-slate-50">
                                <x-trip.cover :trip="$trip" class="h-[60px] w-[84px] shrink-0 rounded-[12px]" />
                                <span class="min-w-0"><span class="block truncate font-medium text-slate-900">{{ $trip->name }}</span><span class="block truncate text-[13px] text-slate-500">{{ $trip->date_range ?? 'No dates yet' }}</span></span>
                            </a></li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    @endif

    @if($approvals->isNotEmpty())
        <section class="card rise mb-5" style="--i:2">
            <div class="card-head"><h2 class="card-title">Waiting for your approval</h2><a href="{{ route('expenses.index', ['status' => 'pending_approval']) }}" class="link text-[13px]">View all</a></div>
            <ul class="px-2 pb-3 sm:px-3">
                @foreach($approvals as $expense)
                    <li class="flex flex-wrap items-center gap-x-4 gap-y-2 rounded-[14px] px-3 py-2.5">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[12px] bg-warning-50 text-warning-600"><x-ui.icon name="clock" /></span>
                        <div class="min-w-0 flex-1 basis-40"><p class="truncate font-medium text-slate-900">{{ $expense->title }}</p><p class="truncate text-[13px] text-slate-500">{{ $expense->createdBy?->name ?? 'Former member' }} · {{ $expense->trip->name }}</p></div>
                        <x-ui.money :value="$expense->amount" class="tnum font-medium text-slate-900" />
                        <a href="{{ route('trips.show', ['trip' => $expense->trip_id, 'tab' => 'expenses', 'status' => 'pending_approval']) }}" class="btn btn-secondary btn-sm">Review</a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Spending, for the chosen period --}}
    <div class="rise mb-4 mt-9 flex flex-wrap items-center justify-between gap-3" style="--i:3">
        <h2 class="text-[24px]">Spending</h2>
        @include('dashboard::partials.period', ['action' => route('dashboard')])
    </div>
    <div class="mb-5 grid grid-cols-1 gap-5 lg:grid-cols-3">
        <section class="card rise lg:col-span-2" style="--i:4">
            <div class="grid grid-cols-2 gap-x-4 gap-y-1 px-5 pb-1 pt-5 sm:grid-cols-3 sm:px-6">
                @foreach([
                    ['Group', $groupSpend, route('expenses.index', $period->query() + ['status' => 'approved'])],
                    ['Your share', $myShare, route('reports.index', array_filter(['period' => $period->key === 'all' ? null : $period->key] + ($period->key === 'custom' ? $period->query() : [])))],
                    ['You paid', $myPaid, route('expenses.index', $period->query() + ['mine' => 1])],
                ] as [$label, $value, $url])
                    <a href="{{ $url }}" @class(["-mx-2 min-w-0 rounded-[12px] px-2 py-1.5 transition-colors hover:bg-slate-50", "col-span-2 sm:col-span-1" => $loop->first])><span class="block text-[13px] text-slate-500">{{ $label }}</span><x-ui.money :value="$value" count class="figure block text-[17px] leading-7 sm:text-2xl sm:leading-8" /></a>
                @endforeach
            </div>
            <div class="px-5 pb-5 pt-4 sm:px-6">@include('dashboard::partials.trend')</div>
        </section>
        <section class="card rise" style="--i:5">
            <div class="card-head"><h2 class="card-title">Where it goes</h2></div>
            <div class="px-5 pb-5 pt-1 sm:px-6"><x-ui.bars empty="No approved expenses in this period." :items="$categories->take(6)->map(fn ($c) => ['label' => $c['name'], 'value' => $c['total'], 'url' => $c['id'] ? route('expenses.index', $period->query() + ['category' => $c['id']]) : null])->when($categories->count() > 6, fn ($list) => $list->push(['label' => 'Other categories', 'value' => $categories->slice(6)->sum('total')]))" /></div>
        </section>
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        <section class="card rise lg:col-span-2" style="--i:6">
            <div class="card-head"><h2 class="card-title">Recent expenses</h2><a href="{{ route('expenses.index') }}" class="link text-[13px]">View all</a></div>
            @include('expense::partials.compact-list', ['expenses' => $recentExpenses, 'withTrip' => true])
        </section>
        <section class="card rise self-start" style="--i:7">
            <div class="card-head"><h2 class="card-title">Biggest trips</h2></div>
            <div class="px-5 pb-5 pt-1 sm:px-6"><x-ui.bars empty="No approved expenses in this period." :items="$topTrips->map(fn ($row) => ['label' => $row->trip->name, 'value' => $row->spend, 'url' => route('trips.show', $row->trip)])" /></div>
        </section>
    </div>
    @endif
</x-app-layout>
