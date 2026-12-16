@use('Modules\Trip\Models\Trip')
{{-- Trip workspace header: identity, actions and tabs. Expects $trip, $tab, $isAdmin, $pendingCount. --}}
<div class="mb-6">
    <div class="flex flex-wrap items-start justify-between gap-x-6 gap-y-4">
        <div class="flex min-w-0 items-start gap-3.5">
            <span class="mt-0.5 hidden h-11 w-11 shrink-0 items-center justify-center rounded-card border border-line bg-white text-navy-700 shadow-card sm:flex" title="{{ $trip->type_label }}"><x-ui.icon :name="$trip->type_icon" :size="20" /></span>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                    <h1 class="text-[22px] font-semibold leading-8 [overflow-wrap:anywhere]">{{ $trip->name }}</h1>
                    <x-ui.badge :tone="Trip::STATUSES[$trip->status]['tone']" :dot="$trip->status === 'ongoing'">{{ Trip::STATUSES[$trip->status]['label'] }}</x-ui.badge>
                </div>
                <p class="mt-0.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-slate-500">
                    @if($trip->destination)<span class="inline-flex items-center gap-1.5"><x-ui.icon name="map-pin" :size="14" class="text-slate-400" />{{ $trip->destination }}</span>@endif
                    <span class="inline-flex items-center gap-1.5"><x-ui.icon name="calendar" :size="14" class="text-slate-400" />{{ $trip->date_range ?? 'No dates yet' }}</span>
                    <span class="inline-flex items-center gap-1.5"><x-ui.icon name="users" :size="14" class="text-slate-400" />{{ $trip->member_count }} {{ Str::plural('person', $trip->member_count) }}</span>
                </p>
            </div>
        </div>
        <div class="no-print flex items-center gap-2">
            @if($canAddExpense ?? false)
                <button type="button" class="btn btn-primary" data-dialog-open="add-expense"><x-ui.icon name="plus" :size="16" />Add expense</button>
            @endif
            <x-ui.menu width="w-56">
                <x-slot:trigger><button type="button" class="btn btn-secondary btn-icon" aria-haspopup="true" :aria-expanded="open" aria-label="More trip actions"><x-ui.icon name="ellipsis" /></button></x-slot:trigger>
                <a href="{{ route('trips.export-pdf', $trip) }}" class="menu-item"><x-ui.icon name="file-text" />Download PDF report</a>
                <a href="{{ route('expenses.export', ['trip' => $trip->id]) }}" class="menu-item"><x-ui.icon name="file-spreadsheet" />Export expenses (CSV)</a>
                @if($isAdmin)
                    <a href="{{ route('trips.show', ['trip' => $trip, 'tab' => 'members']) }}" class="menu-item"><x-ui.icon name="user-plus" />Invite people</a>
                    <a href="{{ route('trips.edit', $trip) }}" class="menu-item"><x-ui.icon name="pencil" />Edit trip</a>
                    <form method="POST" action="{{ route('trips.destroy', $trip) }}" class="mt-1 border-t border-line-soft pt-1" data-confirm="Delete “{{ $trip->name }}”?" data-confirm-body="Everyone on the trip loses access to its expenses and settlements. You cannot undo this." data-confirm-action="Delete trip">
                        @csrf @method('DELETE')
                        <button type="submit" class="menu-item menu-item-danger"><x-ui.icon name="trash-2" />Delete trip</button>
                    </form>
                @endif
            </x-ui.menu>
        </div>
    </div>

    <nav class="tabs no-print -mx-4 mt-5 px-4 sm:mx-0 sm:px-0" aria-label="Trip sections">
        @foreach(['overview' => 'Overview', 'expenses' => 'Expenses', 'settlement' => 'Settlement', 'members' => 'Members', 'itinerary' => 'Itinerary', 'report' => 'Report', 'activity' => 'Activity'] as $key => $label)
            <a href="{{ $key === 'report' ? route('trips.report', $trip) : route('trips.show', ['trip' => $trip] + ($key === 'overview' ? [] : ['tab' => $key])) }}" class="tab first:-ml-3" @if($tab === $key) aria-current="page" @endif>
                {{ $label }}
                @if($key === 'expenses' && $pendingCount)<span class="tnum rounded-full bg-warning-100 px-1.5 text-2xs font-semibold leading-[18px] text-warning-700" title="{{ $pendingCount }} waiting for approval">{{ $pendingCount }}</span>@endif
            </a>
        @endforeach
    </nav>
</div>
