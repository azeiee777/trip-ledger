@use('Modules\Expense\Models\Expense')
{{--
    Filter row for expense tables. Expects $filters, $categories, $action and
    $hidden (query parameters to keep); $trips or $people add a select.
--}}
@php
$more = collect([$filters->category, $filters->payer, $filters->split, $filters->from, $filters->to])->filter()->count();
$keep = $hidden ?? [];
@endphp
<form method="GET" action="{{ $action }}" x-data="{ more: {{ $more ? 'true' : 'false' }} }" class="border-b border-line-soft p-3 sm:px-5" role="search">
    @foreach($keep as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
    @if($filters->sort !== 'date' || $filters->direction !== 'desc')
        <input type="hidden" name="sort" value="{{ $filters->sort }}"><input type="hidden" name="dir" value="{{ $filters->direction }}">
    @endif
    <div class="flex flex-wrap items-center gap-2">
        <div class="relative basis-full sm:max-w-xs sm:flex-1 sm:basis-40">
            <x-ui.icon name="search" :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
            <input type="search" name="q" value="{{ $filters->search }}" placeholder="Search title or note" aria-label="Search expenses" class="input input-sm pl-9">
        </div>
        @isset($trips)
            <select name="trip" class="select select-sm !w-auto max-w-[180px]" aria-label="Trip" onchange="this.form.submit()">
                <option value="">All trips</option>
                @foreach($trips as $option)<option value="{{ $option->id }}" @selected($filters->trip === $option->id)>{{ $option->name }}</option>@endforeach
            </select>
        @endisset
        <select name="status" class="select select-sm !w-auto" aria-label="Status" onchange="this.form.submit()">
            <option value="">Any status</option>
            @foreach(Expense::STATUSES as $key => $option)<option value="{{ $key }}" @selected($filters->status === $key)>{{ $option['label'] }}</option>@endforeach
        </select>
        <button type="button" class="btn btn-secondary btn-sm !h-9" @click="more = ! more" :aria-expanded="more"><x-ui.icon name="sliders-horizontal" :size="15" />Filters @if($more)<span class="tnum rounded-full bg-navy-800 px-1.5 text-2xs leading-[18px] text-white">{{ $more }}</span>@endif</button>
        @if($filters->active())<a href="{{ $action }}{{ $keep ? '?'.http_build_query($keep) : '' }}" class="btn btn-ghost btn-sm !h-9">Clear</a>@endif
    </div>
    <div x-show="more" x-cloak class="mt-3 grid grid-cols-2 gap-3 border-t border-line-soft pt-3 sm:flex sm:flex-wrap sm:items-end">
        <label class="min-w-0 sm:w-44"><span class="label">Category</span>
            <select name="category" class="select select-sm" onchange="this.form.submit()"><option value="">Any</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected($filters->category === $category->id)>{{ $category->name }}</option>@endforeach</select></label>
        @isset($people)
            <label class="min-w-0 sm:w-40"><span class="label">Paid by</span>
                <select name="payer" class="select select-sm" onchange="this.form.submit()"><option value="">Anyone</option>@foreach($people as $person)<option value="{{ $person->id }}" @selected($filters->payer === $person->id)>{{ $person->display_name }}</option>@endforeach</select></label>
        @endisset
        <label @class(['min-w-0 sm:w-36', 'col-span-2' => isset($people)])><span class="label">Split</span>
            <select name="split" class="select select-sm" onchange="this.form.submit()"><option value="">Any</option>@foreach(Expense::SPLIT_TYPES as $key => $option)<option value="{{ $key }}" @selected($filters->split === $key)>{{ $option['label'] }}</option>@endforeach</select></label>
        <label class="col-span-2 min-w-0 min-[360px]:col-span-1 sm:w-40"><span class="label">From</span><input type="date" name="from" value="{{ $filters->from?->toDateString() }}" class="input input-sm"></label>
        <label class="col-span-2 min-w-0 min-[360px]:col-span-1 sm:w-40"><span class="label">To</span><input type="date" name="to" value="{{ $filters->to?->toDateString() }}" class="input input-sm"></label>
        {{-- Lists apply as soon as they change, like Status. Dates wait, since both are usually set. --}}
        <button type="submit" class="btn btn-secondary btn-sm col-span-2 !h-[38px] w-full sm:w-auto">Apply dates</button>
    </div>
</form>
