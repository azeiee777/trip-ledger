{{-- Navigation shared by the desktop sidebar and the mobile menu --}}
@php
$groups = [
    '' => [
        ['Dashboard', route('dashboard'), 'layout-dashboard', request()->routeIs('dashboard')],
        ['Trips', route('trips.index'), 'map', request()->routeIs('trips.*') && ! request()->routeIs('trips.report')],
        ['People', route('people.index'), 'users', request()->routeIs('people.*')],
    ],
    'Money' => [
        ['Expenses', route('expenses.index'), 'receipt-text', request()->routeIs('expenses.*'), $navApprovals],
        ['Settlements', route('settlements.index'), 'arrow-left-right', request()->routeIs('settlements.*')],
        ['Reports', route('reports.index'), 'chart-column', request()->routeIs('reports.*', 'trips.report')],
        ['Activity', route('activity'), 'activity', request()->routeIs('activity')],
    ],
];
@endphp
<nav class="relative flex-1 overflow-y-auto px-3.5 py-2" aria-label="Main">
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
        <div class="nav-trips">
            <p class="nav-heading">On the road</p>
            <ul class="space-y-0.5">
                @foreach($navTrips as $navTrip)
                    @php $isHere = request()->route('trip') instanceof \Modules\Trip\Models\Trip && request()->route('trip')->is($navTrip); @endphp
                    <li>
                        <a href="{{ route('trips.show', $navTrip) }}" @class(['nav-link !h-11', '!text-white' => $isHere])>
                            <x-trip.cover :trip="$navTrip" :travels="false" class="h-7 w-9 shrink-0 rounded-[8px]" />
                            <span class="truncate">{{ $navTrip->name }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</nav>
