@use('Modules\Trip\Models\Trip')
<x-app-layout title="Trips">
    <x-ui.page-header title="Trips" description="Every trip you organise or have joined.">
        <x-slot:actions><a href="{{ route('trips.create') }}" class="btn btn-primary"><x-ui.icon name="plus" :size="16" />New trip</a></x-slot:actions>
    </x-ui.page-header>

    @if($counts->sum() === 0)
        <div class="card">
            <x-ui.empty icon="map" title="Plan your first trip" text="Add a trip, bring in the people you travel with, and record expenses as they happen.">
                <a href="{{ route('trips.create') }}" class="btn btn-primary"><x-ui.icon name="plus" :size="16" />New trip</a>
            </x-ui.empty>
        </div>
    @else
        @php
            $active = $counts->except(Trip::CLOSED_STATUSES)->sum();
            $segments = [null => ['All', $counts->sum()], 'active' => ['Active', $active], 'upcoming' => ['Upcoming', $counts['upcoming'] ?? 0], 'ongoing' => ['Ongoing', $counts['ongoing'] ?? 0], 'completed' => ['Completed', $counts['completed'] ?? 0], 'archived' => ['Archived', $counts['archived'] ?? 0]];
            $filtered = $search !== '' || $status || $type;
        @endphp
        <form method="GET" action="{{ route('trips.index') }}" class="mb-5 flex flex-wrap items-center gap-2" role="search">
            <div class="segmented order-1 w-full sm:w-auto">
                @foreach($segments as $key => [$label, $count])
                    <a href="{{ route('trips.index', array_filter(['status' => $key, 'type' => $type, 'q' => $search, 'sort' => $sort === 'recent' ? null : $sort])) }}" class="segment" @if((string) $status === (string) $key) aria-current="page" @endif>{{ $label }}<span class="tnum font-normal text-slate-400">{{ $count }}</span></a>
                @endforeach
            </div>
            <div class="relative order-2 min-w-[180px] flex-1 lg:max-w-xs">
                <x-ui.icon name="search" :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
                <input type="search" name="q" value="{{ $search }}" placeholder="Search name or destination" aria-label="Search trips" class="input input-sm pl-9">
            </div>
            <select name="type" class="select select-sm order-3 !w-auto" aria-label="Trip type" onchange="this.form.submit()">
                <option value="">All types</option>
                @foreach(Trip::TYPES as $key => $option)<option value="{{ $key }}" @selected($type === $key)>{{ $option['label'] }}</option>@endforeach
            </select>
            <select name="sort" class="select select-sm order-3 !w-auto" aria-label="Sort by" onchange="this.form.submit()">
                @foreach($sorts as $key => $label)<option value="{{ $key }}" @selected($sort === $key)>{{ $label }}</option>@endforeach
            </select>
            @if($status)<input type="hidden" name="status" value="{{ $status }}">@endif
            @if($filtered)<a href="{{ route('trips.index') }}" class="btn btn-ghost btn-sm order-4">Clear</a>@endif
        </form>

        @if($trips->isEmpty())
            <div class="card">
                <x-ui.empty icon="search" title="No trips match" text="Try another search or remove a filter.">
                    <a href="{{ route('trips.index') }}" class="btn btn-secondary">Clear filters</a>
                </x-ui.empty>
            </div>
        @else
            <ul class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach($trips as $trip)
                    @php $net = $balances[$trip->id] ?? 0; @endphp
                    <li>
                        <a href="{{ route('trips.show', $trip) }}" class="card group flex h-full flex-col p-5 transition-colors hover:border-slate-300">
                            <span class="flex items-start justify-between gap-3">
                                <span class="flex min-w-0 items-center gap-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-control bg-slate-100 text-slate-500" title="{{ $trip->type_label }}"><x-ui.icon :name="$trip->type_icon" /></span>
                                    <span class="min-w-0">
                                        <span class="block truncate text-[15px] font-semibold text-slate-900 group-hover:text-navy-700">{{ $trip->name }}</span>
                                        <span class="block truncate text-[13px] text-slate-500">{{ $trip->destination ?: $trip->type_label }}</span>
                                    </span>
                                </span>
                                <x-ui.badge :tone="Trip::STATUSES[$trip->status]['tone']" :dot="$trip->status === 'ongoing'">{{ Trip::STATUSES[$trip->status]['label'] }}</x-ui.badge>
                            </span>
                            <span class="mt-5 flex items-end justify-between gap-3">
                                <span>
                                    <span class="block text-[13px] text-slate-500">Group spend</span>
                                    <x-ui.money :value="$trip->total_spend" class="text-xl font-semibold tracking-tight text-slate-900" />
                                </span>
                                <span class="text-right">
                                    @if($net != 0)
                                        <span class="block text-[13px] text-slate-500">{{ $net > 0 ? 'You get back' : 'You owe' }}</span>
                                        <x-ui.money :value="abs($net)" @class(['font-medium', 'text-success-600' => $net > 0, 'text-danger-600' => $net < 0]) />
                                    @elseif($trip->total_spend > 0)
                                        <span class="inline-flex items-center gap-1 text-[13px] text-slate-500"><x-ui.icon name="check" :size="14" />You’re settled</span>
                                    @endif
                                </span>
                            </span>
                            <span class="mt-auto flex items-center justify-between gap-3 pt-5">
                                <span class="flex items-center gap-1.5 text-[13px] text-slate-500"><x-ui.icon name="calendar" :size="14" class="text-slate-400" />{{ $trip->date_range ?? 'No dates yet' }}</span>
                                <x-ui.avatar-stack :names="$trip->activeMembers->map->display_name" />
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <div class="mt-6">{{ $trips->links() }}</div>
        @endif
    @endif
</x-app-layout>
