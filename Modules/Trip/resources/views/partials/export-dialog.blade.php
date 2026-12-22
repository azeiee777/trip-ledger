{{-- Download the trip report, or one person's statement on this trip. Expects $trip. --}}
@php
$people = $trip->members()->with('user')->orderBy('id')->get()
    ->mapWithKeys(fn ($m) => [$m->id => $m->display_name.($m->user_id === auth()->id() ? ' (you)' : '')]);
@endphp
<x-ui.dialog id="export-trip" title="Download" description="The report for the whole trip, or one person’s statement.">
    <form method="GET" action="{{ route('trips.export', $trip) }}" x-data @submit="setTimeout(() => $el.closest('dialog').close(), 150)">
        <div class="space-y-5 px-6 py-5">
            <x-ui.select name="person" id="export-person" label="For" :options="['all' => 'Whole trip'] + $people->all()" value="all"
                         hint="A statement shows every expense the person paid for or shares in, every payment, and how their balance adds up." />
            <fieldset>
                <legend class="label">Format</legend>
                <div class="grid grid-cols-2 gap-2">
                    <label class="relative cursor-pointer">
                        <input type="radio" name="format" value="pdf" class="peer sr-only" checked>
                        <span class="choice h-11 justify-center text-[13px]"><x-ui.icon name="file-text" :size="16" />PDF</span>
                    </label>
                    <label class="relative cursor-pointer">
                        <input type="radio" name="format" value="csv" class="peer sr-only">
                        <span class="choice h-11 justify-center text-[13px]"><x-ui.icon name="file-spreadsheet" :size="16" />Spreadsheet</span>
                    </label>
                </div>
            </fieldset>
        </div>
        <div class="flex justify-end gap-2 px-6 pb-6">
            <button type="button" class="btn btn-secondary" data-dialog-close>Cancel</button>
            <button type="submit" class="btn btn-primary"><x-ui.icon name="download" :size="16" />Download</button>
        </div>
    </form>
</x-ui.dialog>
