@use('Modules\Trip\Models\Trip')
{{-- Trip details, shared by the create and edit pages --}}
<div class="space-y-5 p-5 sm:p-6">
    <x-ui.input name="name" label="Trip name" :value="$trip->name" placeholder="Chakrata road trip" required maxlength="255" :autofocus="! $trip->exists" />
    <x-ui.input name="destination" label="Destination" :value="$trip->destination" placeholder="Chakrata, Uttarakhand" maxlength="255" optional />

    <fieldset>
        <legend class="label">Type</legend>
        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
            @foreach(Trip::TYPES as $key => $type)
                <label class="relative cursor-pointer">
                    <input type="radio" name="trip_type" value="{{ $key }}" class="peer sr-only" @checked(old('trip_type', $trip->trip_type) === $key)>
                    <span class="flex h-11 items-center gap-2.5 rounded-control border border-line-strong px-3 font-medium text-slate-600 transition-colors hover:border-slate-400 peer-checked:border-navy-800 peer-checked:bg-navy-50 peer-checked:text-navy-800 peer-focus-visible:ring-[3px] peer-focus-visible:ring-accent-600/30"><x-ui.icon :name="$type['icon']" />{{ $type['label'] }}</span>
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

    <x-ui.select name="status" label="Status" :value="$trip->status" :options="array_map(fn ($s) => $s['label'], Trip::STATUSES)"
                 hint="Once a trip is completed or archived, only you can change its expenses." required />
    <x-ui.textarea name="description" label="Notes" :value="$trip->description" rows="3" maxlength="1000" placeholder="Anything the group should know" optional />
</div>
