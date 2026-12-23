@use('Modules\Expense\Models\Expense')
@use('Modules\Core\Support\LocalTime')
{{-- Expense fields, shared by the "Add expense" drawer and the edit page. Runs inside expenseForm (form-state). --}}
@php
$payerId = $expense?->paid_by_member_id ?? $members->firstWhere('user_id', auth()->id())?->id;
@endphp
<div class="space-y-5">
    <div class="grid grid-cols-[minmax(0,1fr)_152px] gap-3 sm:grid-cols-[minmax(0,1fr)_170px] sm:gap-5">
        <div class="min-w-0">
            <div class="mb-1.5 flex items-center justify-between gap-2">
                <label for="expense-amount" class="text-[13px] font-medium text-slate-700"><span x-text="currency === 'INR' ? 'Amount' : 'In rupees'">Amount</span><span class="text-danger-600" aria-hidden="true"> *</span></label>
                <label for="expense-currency" class="sr-only">Currency</label>
                <select id="expense-currency" name="currency" x-model="currency" class="-my-1 h-7 max-w-[92px] cursor-pointer rounded-md border-0 bg-transparent py-0 pl-1.5 pr-6 text-right text-[13px] font-medium text-accent-600 hover:bg-accent-50 focus:outline-none focus:ring-2 focus:ring-accent-600/30" title="Currency it was paid in">
                    @foreach(\Modules\Core\Support\Currencies::codes() as $code)<option value="{{ $code }}">{{ $code }}</option>@endforeach
                </select>
            </div>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-lg text-slate-400" aria-hidden="true">₹</span>
                <input id="expense-amount" name="amount" type="number" inputmode="decimal" step="0.01" min="0.01" max="9999999.99" required x-model="amount" placeholder="0.00" data-autofocus
                       :readonly="currency !== 'INR'" :tabindex="currency !== 'INR' ? -1 : null"
                       @error('amount') aria-invalid="true" aria-describedby="expense-amount-error" @enderror
                       @class(['input no-spin tnum !h-12 pl-9 !text-xl font-semibold read-only:bg-slate-50 read-only:text-slate-600', 'is-invalid' => $errors->has('amount')])>
            </div>
            @error('amount')<p class="error" id="expense-amount-error">{{ $message }}</p>@enderror
        </div>
        <x-ui.input name="expense_date" id="expense-date" type="date" label="Date" class="!h-12" :value="$expense?->expense_date?->format('Y-m-d') ?? LocalTime::today()" required />
    </div>

    <div x-show="currency !== 'INR'" x-cloak class="grid grid-cols-2 gap-3 rounded-card bg-slate-50 p-3.5 sm:gap-5">
        <x-ui.field name="original_amount" id="expense-original" required>
            <label for="expense-original" class="label">Amount in <span x-text="currency"></span><span class="text-danger-600" aria-hidden="true"> *</span></label>
            <input id="expense-original" name="original_amount" type="number" inputmode="decimal" step="0.01" min="0.01" x-model="original" placeholder="0.00"
                   :required="currency !== 'INR'" :disabled="currency === 'INR'" @class(['input no-spin tnum font-semibold', 'is-invalid' => $errors->has('original_amount')])>
        </x-ui.field>
        <x-ui.field name="exchange_rate" id="expense-rate">
            <label for="expense-rate" class="label">₹ for 1 <span x-text="currency"></span><span class="text-danger-600" aria-hidden="true"> *</span></label>
            <input id="expense-rate" name="exchange_rate" type="number" inputmode="decimal" step="0.000001" min="0.000001" x-model="rate" placeholder="83.50"
                   :required="currency !== 'INR'" :disabled="currency === 'INR'" @class(['input no-spin tnum', 'is-invalid' => $errors->has('exchange_rate')])>
        </x-ui.field>
        <p class="col-span-2 -mt-1 text-[13px] text-slate-500" x-text="conversion"></p>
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
                    <span class="choice h-11 justify-center px-1 text-[13px]">{{ $option['label'] }}</span>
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
    <div x-show="type !== 'personal' && ! (type === 'per_car' && ! carGroup)" x-cloak class="overflow-hidden rounded-[16px] border border-line">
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

    @php $receipt = $expense?->receipt_image; @endphp
    <div x-data="receiptField(@js($receipt ? route('expenses.receipt', $expense) : null), @js($receipt && str_ends_with($receipt, '.pdf')))">
        <span class="label">Receipt <span class="font-normal text-slate-400">(optional)</span></span>
        <input type="file" name="receipt" id="expense-receipt" x-ref="file" accept="image/*,application/pdf" class="sr-only" @change="pick($event)">
        <input type="hidden" name="remove_receipt" :value="removed ? 1 : 0" value="0">

        <label for="expense-receipt" x-show="! hasNew && ! showsExisting" class="flex h-14 cursor-pointer items-center justify-center gap-2 rounded-control border border-dashed border-slate-300 text-slate-600 transition-colors hover:border-accent-400 hover:bg-accent-50 hover:text-accent-700">
            <x-ui.icon name="camera" :size="18" /><span>Add a photo of the bill</span>
        </label>

        <div x-show="hasNew || showsExisting" x-cloak class="flex items-center gap-3 rounded-control border border-line p-2 pr-3">
            <a :href="showsExisting ? existing : null" target="_blank" rel="noopener" class="flex size-12 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-slate-100 text-slate-500">
                <template x-if="preview"><img :src="preview" alt="" class="size-full object-cover"></template>
                <template x-if="! preview && showsExisting && ! existingIsPdf"><img :src="existing" alt="" class="size-full object-cover"></template>
                <template x-if="! preview && (isPdf || (showsExisting && existingIsPdf) || (hasNew && ! isPdf))"><x-ui.icon name="file-text" :size="20" /></template>
            </a>
            <div class="min-w-0 flex-1">
                <p class="truncate font-medium text-slate-900" x-text="hasNew ? name : 'Receipt attached'"></p>
                <p class="text-[13px] text-slate-500" x-text="busy ? 'Making it smaller…' : (hasNew ? 'Uploads when you save' : '')"></p>
                <a x-show="showsExisting" :href="existing" target="_blank" rel="noopener" class="link text-[13px]">Open</a>
            </div>
            <label for="expense-receipt" class="btn btn-ghost btn-sm">Change</label>
            <button type="button" class="btn btn-ghost btn-icon btn-sm" @click="remove()" aria-label="Remove receipt"><x-ui.icon name="x" :size="16" /></button>
        </div>
        <p x-show="error" x-text="error" class="error" x-cloak></p>
        @error('receipt')<p class="error">{{ $message }}</p>@enderror
    </div>
</div>
