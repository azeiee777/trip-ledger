@use('Modules\Dashboard\Support\Period')
{{-- Period picker. Expects $period and $action. --}}
<div x-data="{ custom: {{ $period->key === 'custom' ? 'true' : 'false' }} }" class="no-print flex min-w-0 max-w-full flex-wrap items-center gap-2">
    <div class="segmented">
        @foreach(Period::OPTIONS as $key => $label)
            @if($key === 'custom')
                <button type="button" class="segment" @click="custom = ! custom" :aria-pressed="custom">{{ $label }}</button>
            @else
                <a href="{{ $action }}{{ $key === 'all' ? '' : '?period='.$key }}" class="segment" @if($period->key === $key) aria-current="true" @endif>{{ $label }}</a>
            @endif
        @endforeach
    </div>
    <form method="GET" action="{{ $action }}" x-show="custom" x-cloak class="grid w-full grid-cols-1 items-center gap-2 min-[360px]:grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] sm:flex sm:w-auto">
        <input type="hidden" name="period" value="custom">
        <input type="date" name="from" value="{{ $period->key === 'custom' ? $period->from?->toDateString() : '' }}" class="input input-sm sm:!w-[150px]" aria-label="From">
        <span class="hidden text-slate-400 min-[360px]:block" aria-hidden="true">–</span>
        <input type="date" name="to" value="{{ $period->key === 'custom' ? $period->to?->toDateString() : '' }}" class="input input-sm sm:!w-[150px]" aria-label="To">
        <button type="submit" class="btn btn-secondary btn-sm col-span-full !h-[38px]">Apply</button>
    </form>
</div>
