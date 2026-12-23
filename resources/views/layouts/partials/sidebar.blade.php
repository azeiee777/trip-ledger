{{-- Navigation shared by the desktop sidebar and the phone menu: where things are,
     the money pages, and the trips people are on or about to start. --}}
@php
$openTrip = request()->route('trip');
$openTrip = $openTrip instanceof \Modules\Trip\Models\Trip ? $openTrip : null;
$groups = [
    '' => [
        ['Dashboard', route('dashboard'), 'layout-dashboard', request()->routeIs('dashboard')],
        ['Trips', route('trips.index'), 'map', request()->routeIs('trips.*') && ! request()->routeIs('trips.report')],
        ['People', route('people.index'), 'users', request()->routeIs('people.*')],
        ['Activity', route('activity'), 'activity', request()->routeIs('activity')],
    ],
    'Money' => [
        ['Expenses', route('expenses.index'), 'receipt-text', request()->routeIs('expenses.*'), $navApprovals],
        ['Settlements', route('settlements.index'), 'arrow-left-right', request()->routeIs('settlements.*')],
        ['Reports', route('reports.index'), 'chart-column', request()->routeIs('reports.*', 'trips.report')],
    ],
];
@endphp
<nav class="nav-scroll" aria-label="Main">
    @foreach($groups as $heading => $links)
        <div class="nav-group">
            @if($heading)<p class="nav-heading">{{ $heading }}</p>@endif
            <ul class="space-y-0.5">
                @foreach($links as $link)
                    <li>
                        <a href="{{ $link[1] }}" class="nav-link" @if($link[3]) aria-current="page" @endif title="{{ $link[0] }}">
                            <x-ui.icon :name="$link[2]" :size="19" />
                            <span class="nav-label flex-1">{{ $link[0] }}</span>
                            @if($link[4] ?? 0)
                                <span class="nav-count tnum rounded-full bg-warning-500 px-1.5 text-2xs font-semibold leading-[18px] text-navy-950" title="{{ $link[4] }} waiting for your approval">{{ $link[4] }}</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach

    @if($navTrips->isNotEmpty())
        <div class="nav-group">
            <p class="nav-heading">Open trips</p>
            <ul class="space-y-0.5">
                @foreach($navTrips as $navTrip)
                    <li>
                        <a href="{{ route('trips.show', $navTrip) }}" @class(['nav-link nav-trip', 'is-open' => $openTrip?->is($navTrip)]) title="{{ $navTrip->name }}">
                            <x-trip.cover :trip="$navTrip" :travels="false" class="size-9 shrink-0 rounded-[10px]" />
                            <span class="nav-label min-w-0 flex-1">
                                <span class="block truncate leading-5">{{ $navTrip->name }}</span>
                                <span @class(['nav-note', 'is-live' => $navTrip->status === 'ongoing'])>@if($navTrip->status === 'ongoing')<span class="live-dot" aria-hidden="true"></span>@endif{{ $navTrip->timing_label ?? \Modules\Trip\Models\Trip::STATUSES[$navTrip->status]['label'] }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</nav>
