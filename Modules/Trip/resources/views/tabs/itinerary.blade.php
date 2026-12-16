@use('Modules\Trip\Models\TripStop')
@php
$days = $stops->toBase()->groupBy(fn ($stop) => $stop->visit_date?->toDateString() ?? '');
$ordered = $days->except('')->sortKeys()->values()->concat($days->only('')->values());
$lastDate = $days->except('')->keys()->max();
$estimate = $stops->sum(fn ($stop) => (float) $stop->estimated_cost);
$stopErrors = $errors->stop;

$config = [
    'storeUrl' => route('trips.stops.store', $trip),
    'updateUrl' => route('trips.stops.update', [$trip, '__ID__']),
    // After a failed save the dialog reopens with what was typed
    'initial' => $stopErrors->any()
        ? collect(['name', 'place_type', 'visit_date', 'visit_time', 'address', 'notes', 'estimated_cost', 'expense_id'])
            ->mapWithKeys(fn ($field) => [$field => old($field) ?? ''])->put('id', old('stop_id'))->all()
        : null,
];
@endphp
<div x-data="stopForm({{ Js::from($config) }})">
    <section class="card">
        @if($stops->isEmpty())
            <x-ui.empty icon="route" title="No stops yet" :text="$isAdmin ? 'Add hotels, sights and meals to plan each day, and link them to what they cost.' : 'The trip organiser has not planned any stops yet.'">
                @if($isAdmin)<button type="button" class="btn btn-primary" data-dialog-open="stop-dialog" @click="load({ visit_date: @js($trip->start_date?->toDateString() ?? '') })"><x-ui.icon name="plus" :size="16" />Add stop</button>@endif
            </x-ui.empty>
        @else
            <div class="card-head">
                <div>
                    <h2 class="card-title">{{ $stops->count() }} {{ Str::plural('stop', $stops->count()) }}</h2>
                    @if($estimate > 0)<p class="card-note">Estimated cost @money($estimate)</p>@endif
                </div>
                @if($isAdmin)<button type="button" class="btn btn-secondary btn-sm" data-dialog-open="stop-dialog" @click="load({ visit_date: @js($lastDate ?? $trip->start_date?->toDateString() ?? '') })"><x-ui.icon name="plus" :size="15" />Add stop</button>@endif
            </div>
            @foreach($ordered as $items)
                @php
                    $date = $items->first()->visit_date;
                    $onTrip = $date && $trip->start_date && $date->betweenIncluded($trip->start_date, $trip->end_date ?? $trip->start_date);
                @endphp
                <div class="grid grid-cols-1 border-b border-line-soft last:border-b-0 md:grid-cols-[180px_minmax(0,1fr)]">
                    <h3 class="px-5 pb-1 pt-4 md:pb-4">
                        @if($date)
                            <span class="block font-semibold">{{ $date->format('l') }}</span>
                            <span class="block text-[13px] font-normal text-slate-500">{{ $date->format('j M Y') }}@if($onTrip) · Day {{ (int) $trip->start_date->diffInDays($date) + 1 }}@endif</span>
                        @else
                            <span class="block font-semibold">No date yet</span>
                        @endif
                    </h3>
                    <ol class="divide-y divide-line-soft md:border-l md:border-line-soft">
                        @foreach($items as $stop)
                            <li class="flex items-start gap-3 px-5 py-4">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-control bg-slate-100 text-slate-500" title="{{ $stop->type_label }}"><x-ui.icon :name="$stop->type_icon" :size="17" /></span>
                                <div class="min-w-0 flex-1">
                                    <p class="flex flex-wrap items-baseline gap-x-3">
                                        <span class="font-medium text-slate-900 [overflow-wrap:anywhere]">{{ $stop->name }}</span>
                                        @if($stop->time_label)<span class="tnum text-[13px] text-slate-500">{{ $stop->time_label }}</span>@endif
                                    </p>
                                    <p class="text-[13px] text-slate-500 [overflow-wrap:anywhere]">{{ $stop->address ?: $stop->type_label }}</p>
                                    @if($stop->notes)<p class="mt-2 max-w-prose whitespace-pre-line leading-relaxed">{{ $stop->notes }}</p>@endif
                                    <p class="flex flex-wrap gap-2 [&:has(*)]:mt-2">
                                        @if((float) $stop->estimated_cost > 0)<x-ui.badge>Estimate @money($stop->estimated_cost)</x-ui.badge>@endif
                                        {{-- Everyone sees the itinerary, so a linked private expense is not named here --}}
                                        @if($stop->expense && ! $stop->expense->isPersonal())
                                            <a href="{{ route('trips.show', ['trip' => $trip, 'tab' => 'expenses', 'q' => $stop->expense->title]) }}" class="badge badge-info hover:underline"><x-ui.icon name="receipt-text" :size="12" />{{ Str::limit($stop->expense->title, 32) }} @money($stop->expense->amount)</a>
                                        @endif
                                    </p>
                                </div>
                                @if($isAdmin)
                                    @php
                                        $data = [
                                            'id' => $stop->id, 'name' => $stop->name, 'place_type' => $stop->place_type,
                                            'visit_date' => $stop->visit_date?->toDateString() ?? '',
                                            'visit_time' => $stop->visit_time ? substr($stop->visit_time, 0, 5) : '',
                                            'address' => $stop->address ?? '', 'notes' => $stop->notes ?? '',
                                            'estimated_cost' => $stop->estimated_cost ?? '', 'expense_id' => (string) ($stop->expense_id ?? ''),
                                        ];
                                    @endphp
                                    <div class="flex shrink-0">
                                        <button type="button" class="btn btn-ghost btn-icon btn-sm" data-dialog-open="stop-dialog" @click="load({{ Js::from($data) }})" aria-label="Edit {{ $stop->name }}"><x-ui.icon name="pencil" :size="15" /></button>
                                        <form method="POST" action="{{ route('trips.stops.destroy', [$trip, $stop]) }}" data-confirm="Remove “{{ $stop->name }}”?" data-confirm-body="It comes off the itinerary. Linked expenses stay as they are." data-confirm-action="Remove stop">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-ghost btn-icon btn-sm" aria-label="Remove {{ $stop->name }}"><x-ui.icon name="trash-2" :size="15" /></button>
                                        </form>
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endforeach
        @endif
    </section>

    @if($isAdmin)
        <dialog id="stop-dialog" class="modal sm:max-w-lg" aria-labelledby="stop-title" @if($stopErrors->any()) data-open-on-load @endif>
            <div class="flex items-center justify-between border-b border-line-soft px-5 py-4">
                <h2 id="stop-title" class="text-base font-semibold" x-text="editing ? 'Edit stop' : 'Add stop'"></h2>
                <button type="button" class="btn btn-ghost btn-icon btn-sm -mr-2" data-dialog-close aria-label="Close"><x-ui.icon name="x" /></button>
            </div>
            <form method="POST" :action="action" class="flex min-h-0 flex-1 flex-col">
                @csrf
                <input type="hidden" name="_method" :value="editing ? 'PUT' : 'POST'">
                <input type="hidden" name="stop_id" :value="form.id">
                <div class="min-h-0 flex-1 space-y-5 overflow-y-auto p-5">
                    <x-ui.field name="name" id="stop-name" label="Place" bag="stop" required>
                        <input id="stop-name" name="name" x-model="form.name" class="input" maxlength="255" placeholder="Tiger Falls" required data-autofocus>
                    </x-ui.field>
                    <x-ui.field name="place_type" id="stop-type" label="Type" bag="stop" required>
                        <select id="stop-type" name="place_type" x-model="form.place_type" class="select">
                            @foreach(TripStop::TYPES as $key => $type)<option value="{{ $key }}">{{ $type['label'] }}</option>@endforeach
                        </select>
                    </x-ui.field>
                    <div class="grid grid-cols-2 gap-5">
                        <x-ui.field name="visit_date" id="stop-date" label="Date" bag="stop" optional><input id="stop-date" type="date" name="visit_date" x-model="form.visit_date" class="input"></x-ui.field>
                        <x-ui.field name="visit_time" id="stop-time" label="Time" bag="stop" optional><input id="stop-time" type="time" name="visit_time" x-model="form.visit_time" class="input"></x-ui.field>
                    </div>
                    <x-ui.field name="address" id="stop-address" label="Address" bag="stop" optional><input id="stop-address" name="address" x-model="form.address" class="input" maxlength="255"></x-ui.field>
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <x-ui.field name="estimated_cost" id="stop-cost" label="Estimated cost" bag="stop" optional>
                            <div class="relative"><span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400" aria-hidden="true">₹</span><input id="stop-cost" type="number" inputmode="decimal" step="0.01" min="0" max="9999999.99" name="estimated_cost" x-model="form.estimated_cost" class="input no-spin pl-7"></div>
                        </x-ui.field>
                        <x-ui.field name="expense_id" id="stop-expense" label="Linked expense" bag="stop" optional>
                            <select id="stop-expense" name="expense_id" x-model="form.expense_id" class="select">
                                <option value="">None</option>
                                @foreach($linkableExpenses as $expense)<option value="{{ $expense->id }}">{{ Str::limit($expense->title, 34) }} · @money($expense->amount)</option>@endforeach
                            </select>
                        </x-ui.field>
                    </div>
                    <x-ui.field name="notes" id="stop-notes" label="Notes" bag="stop" optional><textarea id="stop-notes" name="notes" x-model="form.notes" class="textarea" rows="3" maxlength="1000"></textarea></x-ui.field>
                </div>
                <div class="flex justify-end gap-2 border-t border-line-soft px-5 py-4">
                    <button type="button" class="btn btn-secondary" data-dialog-close>Cancel</button>
                    <button type="submit" class="btn btn-primary"><span x-text="editing ? 'Save changes' : 'Add stop'"></span></button>
                </div>
            </form>
        </dialog>
    @endif
</div>
