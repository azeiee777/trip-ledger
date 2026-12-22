@use('Modules\Trip\Models\Trip')
{{-- Trip workspace header: identity, actions and tabs. Expects $trip, $tab, $isAdmin, $pendingCount. --}}
<div class="mb-6">
    <x-trip.cover :trip="$trip" live class="rounded-[24px]">
        <div class="relative flex min-h-[216px] flex-col justify-end bg-gradient-to-t from-navy-950/80 via-navy-950/35 to-transparent p-5 sm:min-h-[248px] sm:p-7">
            <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-4">
                <div class="rise min-w-0" style="--i:2">
                    <x-ui.badge :tone="Trip::STATUSES[$trip->status]['tone']" :dot="$trip->status === 'ongoing'" class="!bg-white/90 backdrop-blur">{{ Trip::STATUSES[$trip->status]['label'] }}</x-ui.badge>
                    <h1 class="mt-2.5 text-[32px] leading-[1.1] !text-white [overflow-wrap:anywhere] sm:text-[42px]">{{ $trip->name }}</h1>
                    <p class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-white/85">
                        @if($trip->destination)<span class="inline-flex items-center gap-1.5"><x-ui.icon name="map-pin" :size="15" />{{ $trip->destination }}</span>@endif
                        <span class="inline-flex items-center gap-1.5"><x-ui.icon name="calendar" :size="15" />{{ $trip->date_range ?? 'No dates yet' }}</span>
                        <span class="inline-flex items-center gap-1.5"><x-ui.icon name="users" :size="15" />{{ $trip->member_count }} {{ Str::plural('person', $trip->member_count) }}</span>
                    </p>
                </div>
                <div class="rise no-print flex items-center gap-2" style="--i:3">
                    @if($canAddExpense ?? false)
                        <button type="button" class="btn btn-on-navy" data-dialog-open="add-expense"><x-ui.icon name="plus" :size="17" />Add expense</button>
                    @endif
                    @if($isAdmin)<a href="{{ route('trips.edit', $trip) }}" class="btn btn-glass btn-icon" aria-label="Edit trip" title="Edit trip"><x-ui.icon name="pencil" :size="17" /></a>@endif
                    <button type="button" class="btn btn-glass btn-icon" data-dialog-open="export-trip" aria-label="Download a report or statement" title="Download"><x-ui.icon name="download" :size="17" /></button>
                    @auth<a href="{{ route('trips.create', ['from' => $trip->id]) }}" class="btn btn-glass btn-icon" aria-label="Plan a new trip with the same people" title="Plan again with the same people"><x-ui.icon name="copy" :size="17" /></a>@endauth
                </div>
            </div>
        </div>
    </x-trip.cover>

    <nav class="tabs no-print -mx-4 mt-4 px-4 sm:mx-0 sm:px-0" aria-label="Trip sections">
        @foreach(['overview' => 'Overview', 'expenses' => 'Expenses', 'settlement' => 'Settlement', 'members' => 'Members', 'itinerary' => 'Itinerary', 'report' => 'Report', 'activity' => 'Activity'] as $key => $label)
            <a href="{{ $key === 'report' ? route('trips.report', $trip) : route('trips.show', ['trip' => $trip] + ($key === 'overview' ? [] : ['tab' => $key])) }}" class="tab" @if($tab === $key) aria-current="page" @endif>
                {{ $label }}
                @if($key === 'expenses' && $pendingCount)<span class="tnum rounded-full bg-warning-500 px-1.5 text-2xs font-semibold leading-[18px] text-navy-950" title="{{ $pendingCount }} waiting for approval">{{ $pendingCount }}</span>@endif
            </a>
        @endforeach
    </nav>
</div>

@include('trip::partials.export-dialog')
