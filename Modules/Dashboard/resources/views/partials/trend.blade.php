@use('Modules\Core\Support\Money')
{{--
    Group spend next to the user's share. Drawn in HTML: every column is
    focusable, carries its own tooltip, and the same numbers are in the table
    below for screen readers. Expects $trend.
--}}
@php
$points = $trend['points'];
$peak = max(array_map(fn ($p) => max($p['group'], $p['mine']), $points) ?: [0]);

// Round the axis up to a clean step, four steps high
$raw = max(1, $peak / 4);
$power = 10 ** floor(log10($raw));
$step = collect([1, 1.5, 2, 2.5, 3, 4, 5, 7.5, 10])->map(fn ($m) => $m * $power)->first(fn ($s) => $s >= $raw);
$top = $step * 4;
$every = (int) ceil(count($points) / 12); // thin out labels on daily charts
@endphp
<figure>
    <div class="mb-4 flex flex-wrap items-center gap-x-5 gap-y-1 text-[13px] text-slate-500" aria-hidden="true">
        <span class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-[3px] bg-accent-600"></span>Whole group</span>
        <span class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-[3px] bg-share-500"></span>Your share</span>
    </div>
    <div class="grid grid-cols-[auto_minmax(0,1fr)] gap-x-3" aria-hidden="true">
        <div class="tnum relative h-52 w-11 text-right text-xs text-slate-400">
            @foreach(range(4, 0) as $tick)<span class="absolute right-0 -translate-y-1/2" style="top:{{ (4 - $tick) * 25 }}%">{{ Money::compact($tick * $step) }}</span>@endforeach
        </div>
        <div class="relative h-52">
            @foreach(range(0, 4) as $line)<span class="absolute inset-x-0 border-t {{ $line === 4 ? 'border-line-strong' : 'border-line-soft' }}" style="top:{{ $line * 25 }}%"></span>@endforeach
            <div class="absolute inset-0 flex">
                @foreach($points as $point)
                    <div class="group relative flex min-w-0 flex-1 items-end justify-center gap-0.5 px-px rounded-t-[10px] transition-colors hover:bg-navy-900/[0.04]">
                        <span class="grow-y w-full max-w-[22px] rounded-t-[7px] bg-accent-600 transition-opacity group-hover:opacity-85" style="--i:{{ $loop->index }};height:{{ $point['group'] / $top * 100 }}%"></span>
                        <span class="grow-y w-full max-w-[22px] rounded-t-[7px] bg-share-500 transition-opacity group-hover:opacity-85" style="--i:{{ $loop->index + 2 }};height:{{ $point['mine'] / $top * 100 }}%"></span>
                        <span @class(['pointer-events-none absolute bottom-full z-10 mb-1 hidden whitespace-nowrap rounded-control bg-navy-900 px-3 py-2 text-left text-[13px] text-white shadow-pop group-hover:block', match (true) { $loop->index < count($points) / 4 => 'left-0', $loop->index >= count($points) * 3 / 4 => 'right-0', default => 'left-1/2 -translate-x-1/2' }])
                              style="bottom:{{ min(60, max($point['group'], $point['mine']) / $top * 100) }}%">
                            <span class="mb-1 block text-white/70">{{ $point['title'] }}</span>
                            <span class="flex items-center gap-2"><span class="h-0.5 w-3 rounded bg-accent-500"></span><span class="tnum font-medium">@money($point['group'])</span><span class="text-white/70">group</span></span>
                            <span class="flex items-center gap-2"><span class="h-0.5 w-3 rounded bg-share-500"></span><span class="tnum font-medium">@money($point['mine'])</span><span class="text-white/70">you</span></span>
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
        <span></span>
        <div class="mt-2 flex text-xs text-slate-400">
            @foreach($points as $point)<span class="min-w-0 flex-1 text-center">@if($loop->index % $every === 0){{ $point['label'] }}@endif</span>@endforeach
        </div>
    </div>
    <div class="sr-only"><table>
        <caption>Group spend and your share per {{ $trend['unit'] }}, {{ $trend['range'] }}</caption>
        <thead><tr><th>{{ ucfirst($trend['unit']) }}</th><th>Group</th><th>You</th></tr></thead>
        <tbody>@foreach($points as $point)<tr><th scope="row">{{ $point['title'] }}</th><td>@money($point['group'])</td><td>@money($point['mine'])</td></tr>@endforeach</tbody>
    </table></div>
</figure>
