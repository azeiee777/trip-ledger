@props(['items', 'empty' => 'Nothing to show yet.'])
{{--
    Ranked horizontal bars: one hue, because the label already says what each bar
    is. items: [['label', 'value', 'url' => null], …], largest first.
--}}
@php
$items = collect($items);
$max = max(1, (float) $items->max('value'));
$sum = max(1, (float) $items->sum('value'));
@endphp
@if($items->isEmpty())
    <p class="py-8 text-center text-slate-500">{{ $empty }}</p>
@else
<ul {{ $attributes->class('space-y-1') }}>
    @foreach($items as $item)
        @php $tag = empty($item['url']) ? 'div' : 'a'; @endphp
        <li style="--i:{{ $loop->index }}">
            <{{ $tag }} @if($tag === 'a') href="{{ $item['url'] }}" @endif @class(['-mx-2.5 block rounded-control px-2.5 py-2', 'transition-colors hover:bg-slate-50' => $tag === 'a'])>
                <span class="flex items-baseline justify-between gap-3">
                    <span class="truncate text-slate-700">{{ $item['label'] }}</span>
                    <span class="flex shrink-0 items-baseline gap-2">
                        <span class="tnum text-[13px] text-slate-400">{{ $item['value'] / $sum < 0.01 ? '<1' : round($item['value'] / $sum * 100) }}%</span>
                        <x-ui.money :value="$item['value']" class="tnum font-medium text-slate-900" />
                    </span>
                </span>
                <span class="mt-2 block h-2 overflow-hidden rounded-full bg-slate-100" aria-hidden="true"><span class="grow-x block h-full rounded-full bg-accent-600" style="width:{{ max(0.8, $item['value'] / $max * 100) }}%"></span></span>
            </{{ $tag }}>
        </li>
    @endforeach
</ul>
@endif
