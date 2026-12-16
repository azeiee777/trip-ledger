@use('Modules\Trip\Models\Trip')
<x-app-layout title="Dashboard">
    <x-ui.page-header title="Dashboard">
        <x-slot:actions>@include('dashboard::partials.period', ['action' => route('dashboard')])</x-slot:actions>
    </x-ui.page-header>

    {{-- Things that wait for this user --}}
    @foreach($invitations as $invite)
        <div class="card mb-4 flex flex-wrap items-center gap-x-4 gap-y-3 p-4 sm:px-5">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-control bg-accent-50 text-accent-600"><x-ui.icon name="mail" /></span>
            <p class="min-w-0 flex-1 basis-56"><span class="font-medium text-slate-900">{{ $invite->trip->owner?->name ?? 'Someone' }}</span> invited you to <span class="font-medium text-slate-900">{{ $invite->trip->name }}</span></p>
            <div class="flex gap-2">
                <form method="POST" action="{{ route('invitations.decline', $invite) }}" data-confirm="Decline this invite?" data-confirm-body="The organiser can invite you again later." data-confirm-action="Decline">@csrf<button type="submit" class="btn btn-secondary btn-sm">Decline</button></form>
                <form method="POST" action="{{ route('invitations.accept', $invite) }}">@csrf<button type="submit" class="btn btn-primary btn-sm">Join trip</button></form>
            </div>
        </div>
    @endforeach

    @if($tripCounts['total'] === 0)
        <div class="card">
            <x-ui.empty icon="map" title="Start with a trip" text="Create a trip, add the people you travel with, and TripLedger keeps track of who paid and who owes.">
                <a href="{{ route('trips.create') }}" class="btn btn-primary"><x-ui.icon name="plus" :size="16" />New trip</a>
            </x-ui.empty>
        </div>
    @else
    <div class="mb-5 grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]">
        <a href="{{ route('settlements.index') }}" class="card block transition-colors hover:border-slate-300" aria-label="Open settlements">
            @include('settlement::partials.position')
        </a>
        <div class="card grid grid-cols-2 [&>*:nth-child(-n+2)]:border-b [&>*:nth-child(odd)]:border-r [&>*]:border-line-soft">
            @foreach([
                ['Group spend', $groupSpend, $expenseCount.' '.Str::plural('expense', $expenseCount), route('expenses.index', $period->query() + ['status' => 'approved'])],
                ['Your share', $myShare, $groupSpend > 0 ? round($myShare / $groupSpend * 100).'% of group spend' : 'Nothing shared yet', route('reports.index', array_filter(['period' => $period->key === 'all' ? null : $period->key] + ($period->key === 'custom' ? $period->query() : [])))],
                ['You paid', $myPaid, 'Before settling up', route('expenses.index', $period->query() + ['mine' => 1])],
            ] as [$label, $value, $note, $url])
                <a href="{{ $url }}" class="p-4 transition-colors first:rounded-tl-card hover:bg-slate-50 sm:p-5">
                    <span class="block text-[13px] text-slate-500">{{ $label }}</span>
                    <x-ui.money :value="$value" class="mt-1 block text-xl font-semibold tracking-tight text-slate-900 sm:text-2xl" />
                    <span class="mt-1 block text-[13px] text-slate-500">{{ $note }}</span>
                </a>
            @endforeach
            <a href="{{ route('trips.index') }}" class="rounded-br-card p-4 transition-colors hover:bg-slate-50 sm:p-5">
                <span class="block text-[13px] text-slate-500">Trips</span>
                <span class="mt-1 block text-xl font-semibold tracking-tight text-slate-900 sm:text-2xl">{{ $tripCounts['total'] }}</span>
                <span class="mt-1 block text-[13px] text-slate-500">{{ $tripCounts['active'] }} active, {{ $tripCounts['completed'] }} completed</span>
            </a>
        </div>
    </div>

    @if($approvals->isNotEmpty())
        <section class="card mb-5">
            <div class="card-head"><h2 class="card-title flex items-center gap-2"><x-ui.icon name="clock" class="text-warning-500" />Waiting for your approval</h2><a href="{{ route('expenses.index', ['status' => 'pending_approval']) }}" class="link text-[13px]">View all</a></div>
            <ul class="divide-y divide-line-soft">
                @foreach($approvals as $expense)
                    <li class="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-3">
                        <div class="min-w-0 flex-1 basis-48"><p class="truncate font-medium text-slate-900">{{ $expense->title }}</p><p class="truncate text-[13px] text-slate-500">{{ $expense->createdBy?->name ?? 'Former member' }} · {{ $expense->trip->name }}</p></div>
                        <x-ui.money :value="$expense->amount" class="tnum font-medium text-slate-900" />
                        <a href="{{ route('trips.show', ['trip' => $expense->trip_id, 'tab' => 'expenses', 'status' => 'pending_approval']) }}" class="btn btn-secondary btn-sm">Review</a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <div class="mb-5 grid grid-cols-1 gap-5 lg:grid-cols-3">
        <section class="card lg:col-span-2">
            <div class="card-head"><div><h2 class="card-title">Spending per {{ $trend['unit'] }}</h2><p class="card-note">{{ $trend['range'] }}</p></div></div>
            <div class="px-5 pb-5 pt-4">@include('dashboard::partials.trend')</div>
        </section>
        <section class="card">
            <div class="card-head"><h2 class="card-title">Where it goes</h2></div>
            <div class="px-5 py-4"><x-ui.bars empty="No approved expenses in this period." :items="$categories->take(6)->map(fn ($c) => ['label' => $c['name'], 'value' => $c['total'], 'url' => $c['id'] ? route('expenses.index', $period->query() + ['category' => $c['id']]) : null])->when($categories->count() > 6, fn ($list) => $list->push(['label' => 'Other categories', 'value' => $categories->slice(6)->sum('total')]))" /></div>
        </section>
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        <section class="card lg:col-span-2">
            <div class="card-head"><h2 class="card-title">Recent expenses</h2><a href="{{ route('expenses.index') }}" class="link text-[13px]">View all</a></div>
            @include('expense::partials.compact-list', ['expenses' => $recentExpenses, 'withTrip' => true])
        </section>
        <div class="space-y-5">
            <section class="card">
                <div class="card-head"><h2 class="card-title">Active trips</h2><a href="{{ route('trips.index', ['status' => 'active']) }}" class="link text-[13px]">View all</a></div>
                @if($activeTrips->isEmpty())
                    <p class="px-5 py-8 text-center text-slate-500">Nothing planned. <a href="{{ route('trips.create') }}" class="link">Create a trip</a></p>
                @else
                    <ul class="divide-y divide-line-soft">
                        @foreach($activeTrips as $trip)
                            <li><a href="{{ route('trips.show', $trip) }}" class="block px-5 py-3 transition-colors hover:bg-slate-50">
                                <span class="flex items-center justify-between gap-3"><span class="truncate font-medium text-slate-900">{{ $trip->name }}</span><x-ui.badge :tone="Trip::STATUSES[$trip->status]['tone']" :dot="$trip->status === 'ongoing'">{{ Trip::STATUSES[$trip->status]['label'] }}</x-ui.badge></span>
                                <span class="mt-1.5 flex items-center justify-between gap-3 text-[13px] text-slate-500"><span>{{ $trip->date_range ?? 'No dates yet' }}</span><x-ui.avatar-stack :names="$trip->activeMembers->map->display_name" :size="22" /></span>
                            </a></li>
                        @endforeach
                    </ul>
                @endif
            </section>
            <section class="card">
                <div class="card-head"><h2 class="card-title">Biggest trips</h2></div>
                <div class="px-5 py-4"><x-ui.bars empty="No approved expenses in this period." :items="$topTrips->map(fn ($row) => ['label' => $row->trip->name, 'value' => $row->spend, 'url' => route('trips.show', $row->trip)])" /></div>
            </section>
        </div>
    </div>

    @if($partners->isNotEmpty())
        <section class="card mt-5 flex flex-wrap items-center gap-x-8 gap-y-4 px-5 py-4">
            <h2 class="card-title">Who you travel with</h2>
            <ul class="flex flex-wrap gap-x-7 gap-y-3">
                @foreach($partners as $partner)
                    <li class="flex items-center gap-2.5"><x-ui.avatar :name="$partner->user->name" :size="30" /><span><span class="block font-medium leading-5 text-slate-900">{{ $partner->user->name }}</span><span class="block text-[13px] leading-4 text-slate-500">{{ $partner->trips }} {{ Str::plural('trip', $partner->trips) }}</span></span></li>
                @endforeach
            </ul>
        </section>
    @endif
    @endif
</x-app-layout>
