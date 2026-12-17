{{-- What to do next, before anybody is chosen --}}
@php $open = $rows->filter(fn ($row) => $row->between != 0)->sortByDesc(fn ($row) => abs($row->between)); @endphp
@if($open->isNotEmpty())
    <section class="card rise mb-5" style="--i:1">
        <div class="card-head"><h2 class="card-title">Settle next</h2></div>
        <ul class="px-2 pb-3 sm:px-3">
            @foreach($open->take(6) as $row)
                <li><a href="{{ route('people.show', $row->person) }}" class="flex items-center gap-3 rounded-[14px] px-3 py-2.5 transition-colors hover:bg-slate-50">
                    <x-ui.avatar :name="$row->person->name" :size="38" />
                    <span class="min-w-0 flex-1"><span class="block truncate font-medium text-slate-900">{{ $row->person->name }}</span><span class="block text-[13px] text-slate-500">{{ $row->between > 0 ? 'owes you' : 'you owe' }}</span></span>
                    <x-ui.money :value="abs($row->between)" :class="'tnum font-medium '.($row->between > 0 ? 'text-success-600' : 'text-danger-600')" />
                    <x-ui.icon name="chevron-right" :size="16" class="text-slate-300" />
                </a></li>
            @endforeach
        </ul>
    </section>
@endif

@if($incomplete->isNotEmpty())
    <section class="card rise" style="--i:2">
        <div class="card-head">
            <div><h2 class="card-title">Fill in the gaps</h2><p class="card-note">A UPI ID lets people pay them in one tap. An email lets them join the trip.</p></div>
        </div>
        <ul class="grid grid-cols-1 gap-x-2 px-2 pb-3 sm:grid-cols-2 sm:px-3">
            @foreach($incomplete as $row)
                <li><a href="{{ route('people.show', ['person' => $row->person, 'edit' => 1]) }}" class="flex items-center gap-3 rounded-[14px] px-3 py-2.5 transition-colors hover:bg-slate-50">
                    <x-ui.avatar :name="$row->person->name" :size="34" />
                    <span class="min-w-0 flex-1"><span class="block truncate font-medium text-slate-900">{{ $row->person->name }}</span><span class="block truncate text-[13px] text-slate-500">No {{ collect($row->person->missing_details)->join(', ', ' or ') }}</span></span>
                    <x-ui.icon name="plus" :size="16" class="text-accent-600" />
                </a></li>
            @endforeach
        </ul>
    </section>
@endif

@if($counts[''] === 0)
    <section class="card">
        <x-ui.empty icon="users" title="Who do you travel with?" text="Everyone you add to a trip is saved here, with what they paid and owe across all your trips.">
            <button type="button" class="btn btn-primary" data-dialog-open="add-person"><x-ui.icon name="user-plus" :size="16" />Add a person</button>
            <a href="{{ route('trips.create') }}" class="btn btn-secondary">New trip</a>
        </x-ui.empty>
    </section>
@endif
