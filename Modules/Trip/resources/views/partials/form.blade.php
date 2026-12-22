@use('Modules\Trip\Models\Trip')
{{-- Trip details, shared by the create and edit pages --}}
<div class="space-y-6 p-6 sm:p-8 sm:pb-7">
    <x-ui.input name="name" label="Trip name" :value="$trip->name" placeholder="Chakrata road trip" required maxlength="255" :autofocus="! $trip->exists" />
    <x-ui.input name="destination" label="Destination" :value="$trip->destination" placeholder="Chakrata, Uttarakhand" maxlength="255" optional />

    <fieldset>
        <legend class="label">Type</legend>
        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
            @foreach(Trip::TYPES as $key => $type)
                <label class="relative cursor-pointer">
                    <input type="radio" name="trip_type" value="{{ $key }}" class="peer sr-only" @checked(old('trip_type', $trip->trip_type) === $key)>
                    <span class="choice h-12 gap-2 px-3 text-[13px] leading-tight max-[359px]:[&>svg]:hidden sm:gap-2.5 sm:px-3.5 sm:text-sm"><x-ui.icon :name="$type['icon']" />{{ $type['label'] }}</span>
                </label>
            @endforeach
        </div>
        @error('trip_type')<p class="error">{{ $message }}</p>@enderror
    </fieldset>

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-ui.input name="start_date" type="date" label="Start date" :value="$trip->start_date?->format('Y-m-d')" optional
                    oninput="document.getElementById('end_date').min = this.value" />
        <x-ui.input name="end_date" type="date" label="End date" :value="$trip->end_date?->format('Y-m-d')" :min="old('start_date', $trip->start_date?->format('Y-m-d'))" optional />
    </div>

    <x-ui.input name="budget" type="number" label="Budget for the whole group" :value="$trip->budget" prefix="₹" inputmode="decimal" step="0.01" min="1" placeholder="50000"
                hint="Everyone sees how much of it is spent. Leave empty for no budget." optional />

    <x-ui.select name="status" label="Status" :value="$trip->status" :options="array_map(fn ($s) => $s['label'], Trip::STATUSES)"
                 hint="Once a trip is completed or archived, only you can change its expenses." required />
    <x-ui.textarea name="description" label="Notes" :value="$trip->description" rows="3" maxlength="1000" placeholder="Anything the group should know" optional />
</div>
