@use('Modules\Expense\Models\Expense')
@use('Modules\Core\Support\LocalTime')
{{-- Expense fields, shared by the "Add expense" drawer and the edit page. Runs inside expenseForm (form-state). --}}
@php
$payerId = $expense?->paid_by_member_id ?? $members->firstWhere('user_id', auth()->id())?->id;
@endphp
<div class="space-y-5">
    <div class="grid grid-cols-[minmax(0,1fr)_152px] gap-3 sm:grid-cols-[minmax(0,1fr)_170px] sm:gap-5">
        <x-ui.field name="amount" id="expense-amount" label="Amount" required>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-lg text-slate-400" aria-hidden="true">₹</span>
                <input id="expense-amount" name="amount" type="number" inputmode="decimal" step="0.01" min="0.01" max="9999999.99" required x-model="amount" placeholder="0.00" data-autofocus
                       @error('amount') aria-invalid="true" aria-describedby="expense-amount-error" @enderror
                       @class(['input no-spin tnum !h-12 pl-9 !text-xl font-semibold', 'is-invalid' => $errors->has('amount')])>
            </div>
        </x-ui.field>
        <x-ui.input name="expense_date" id="expense-date" type="date" label="Date" class="!h-12" :value="$expense?->expense_date?->format('Y-m-d') ?? LocalTime::today()" required />
    </div>

    <x-ui.input name="title" id="expense-title" label="What was it for?" :value="$expense?->title" placeholder="Dinner at the dhaba" maxlength="255" required />

    <div class="grid grid-cols-2 gap-3 sm:gap-5">
        <x-ui.select name="paid_by_member_id" id="expense-payer" label="Paid by" :value="$payerId" placeholder="Choose a person" required
                     :options="$members->mapWithKeys(fn ($m) => [$m->id => $m->user_id === auth()->id() ? $m->display_name.' (you)' : $m->display_name])" />
        <x-ui.select name="category_id" id="expense-category" label="Category" :value="$expense?->category_id" placeholder="No category" :options="$categories->pluck('name', 'id')" optional />
    </div>

    <fieldset>
        <legend class="label">How should it be split?</legend>
        <div class="grid grid-cols-3 gap-1.5 sm:grid-cols-5">
            @foreach(Expense::SPLIT_TYPES as $key => $option)
                <label class="relative cursor-pointer">
                    <input type="radio" name="split_type" value="{{ $key }}" class="peer sr-only" x-model="type">
                    <span class="flex h-10 items-center justify-center rounded-control border border-line-strong px-1 text-[13px] font-medium text-slate-600 transition-colors hover:border-slate-400 peer-checked:border-navy-800 peer-checked:bg-navy-50 peer-checked:text-navy-800 peer-focus-visible:ring-[3px] peer-focus-visible:ring-accent-600/30">{{ $option['label'] }}</span>
                </label>
            @endforeach
        </div>
        @foreach(Expense::SPLIT_TYPES as $key => $option)
            <p class="hint" x-show="type === '{{ $key }}'" x-cloak>{{ $option['hint'] }}.@if($key === 'personal') Only you and the trip organiser can see it.@endif</p>
        @endforeach
        @error('split_type')<p class="error">{{ $message }}</p>@enderror
    </fieldset>

    {{-- Car group --}}
    <div x-show="type === 'per_car'" x-cloak>
        @if($carGroups->isEmpty())
            <x-ui.alert tone="warning" title="No car groups yet">
                @can('update', $trip)
                    Create one under <a class="link" href="{{ route('trips.show', ['trip' => $trip, 'tab' => 'members']) }}#car-groups">Members</a> first.
                @else
                    Ask the trip organiser to set one up.
                @endcan
            </x-ui.alert>
        @else
            <x-ui.field name="car_group_id" id="expense-car" label="Car group" required>
                <select name="car_group_id" id="expense-car" x-model="carGroup" :disabled="type !== 'per_car'" :required="type === 'per_car'" @class(['select', 'is-invalid' => $errors->has('car_group_id')])>
                    <option value="">Choose a car group</option>
                    @foreach($carGroups as $car)<option value="{{ $car->id }}">{{ $car->name }}</option>@endforeach
                </select>
            </x-ui.field>
        @endif
    </div>

    {{-- Who owes what: one list for every split type --}}
    <div x-show="type !== 'personal' && ! (type === 'per_car' && ! carGroup)" x-cloak class="overflow-hidden rounded-card border border-line">
        <div class="flex min-h-10 items-center justify-between gap-3 border-b border-line-soft bg-slate-50/70 px-4 py-1.5">
            <span class="text-[13px] font-medium text-slate-500" x-text="type === 'equal' ? 'Who shares it?' : 'Each person owes'"></span>
            <button type="button" class="link text-[13px]" x-show="type === 'equal' && people.length > 1" @click="toggleAll()" x-text="allIncluded ? 'Clear all' : 'Select all'"></button>
            <button type="button" class="link text-[13px]" x-show="type === 'custom' || type === 'percentage'" @click="fillEvenly()">Split evenly</button>
        </div>
        <ul class="divide-y divide-line-soft">
            <template x-for="person in people" :key="person.id">
                <li x-show="type !== 'per_car' || inCar(person)" class="flex min-h-[52px] items-center gap-3 px-4 py-1.5">
                    <template x-if="type === 'equal'">
                        <label class="flex flex-1 cursor-pointer items-center gap-3 self-stretch">
                            <input type="checkbox" class="checkbox" value="1" :name="`splits[${person.id}]`" x-model="person.included">
                            <span class="min-w-0 truncate" :class="person.included ? 'text-slate-900' : 'text-slate-400'" x-text="person.name"></span>
                        </label>
                    </template>
                    <template x-if="type !== 'equal'"><span class="min-w-0 flex-1 truncate text-slate-900" x-text="person.name"></span></template>

                    <template x-if="type === 'custom'">
                        <span class="relative w-32"><span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400" aria-hidden="true">₹</span>
                            <input type="number" inputmode="decimal" step="0.01" min="0" placeholder="0.00" :name="`splits[${person.id}]`" x-model="person.custom" :aria-label="`Amount for ${person.name}`" class="input input-sm no-spin tnum pl-7 text-right"></span>
                    </template>
                    <template x-if="type === 'percentage'">
                        <span class="relative w-24"><input type="number" inputmode="decimal" step="0.01" min="0" max="100" placeholder="0" :name="`splits[${person.id}]`" x-model="person.percent" :aria-label="`Percentage for ${person.name}`" class="input input-sm no-spin tnum pr-7 text-right"><span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-slate-400" aria-hidden="true">%</span></span>
                    </template>
                    <span x-show="type !== 'custom'" class="tnum w-24 shrink-0 text-right" :class="shares[person.id] ? 'text-slate-900' : 'text-slate-400'" x-text="share(person)"></span>
                </li>
            </template>
        </ul>
        <p x-show="status.text" class="flex items-center gap-1.5 border-t border-line-soft px-4 py-2.5 text-[13px] font-medium" :class="status.ok ? 'text-success-600' : 'text-warning-600'" aria-live="polite">
            <span x-show="status.ok"><x-ui.icon name="circle-check" :size="15" /></span><span x-show="! status.ok"><x-ui.icon name="circle-alert" :size="15" /></span>
            <span x-text="status.text"></span>
        </p>
    </div>
    @foreach(['splits', 'splits.*'] as $key)
        @foreach(collect($errors->get($key))->flatten()->unique() as $message)<p class="error !mt-2">{{ $message }}</p>@endforeach
    @endforeach

    <x-ui.textarea name="note" id="expense-note" label="Note" :value="$expense?->note" rows="2" maxlength="500" class="!min-h-[64px]" optional />
</div>
