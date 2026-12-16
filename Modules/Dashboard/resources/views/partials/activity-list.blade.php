@use('Modules\Core\Support\ActivityPresenter')
@use('Modules\Core\Support\LocalTime')
{{-- Activity feed grouped by day. Expects $logs (paginator); $withTrip links each entry to its trip. --}}
@php
$today = LocalTime::now()->startOfDay();
$byDay = $logs->getCollection()->groupBy(fn ($log) => LocalTime::at($log->created_at)->toDateString());
@endphp
@foreach($byDay as $day => $entries)
    @php $date = \Carbon\CarbonImmutable::parse($day, config('ledger.timezone')); @endphp
    <div class="border-b border-line-soft last:border-b-0">
        <h3 class="px-5 pb-1 pt-4 text-[13px] font-medium text-slate-500">{{ $date->isSameDay($today) ? 'Today' : ($date->isSameDay($today->subDay()) ? 'Yesterday' : $date->format('l, j F Y')) }}</h3>
        <ul class="pb-2">
            @foreach($entries as $log)
                @php $item = ActivityPresenter::present($log); @endphp
                <li class="flex items-start gap-3 px-5 py-2.5">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-500"><x-ui.icon :name="$item['icon']" :size="15" /></span>
                    <p class="min-w-0 flex-1 pt-1.5 [overflow-wrap:anywhere]">
                        <span class="font-medium text-slate-900">{{ $log->user_id === auth()->id() ? 'You' : ($log->user?->name ?? 'A former member') }}</span>
                        {{ $item['text'] }}@if($item['amount']), <span class="tnum text-slate-900">{{ $item['amount'] }}</span>@endif
                        @if($withTrip)<a href="{{ route('trips.show', $log->trip_id) }}" class="block text-[13px] text-slate-500 hover:text-slate-900 hover:underline">{{ $log->trip->name }}</a>@endif
                    </p>
                    <time class="tnum shrink-0 pt-1.5 text-[13px] text-slate-400" datetime="{{ $log->created_at->toIso8601String() }}">{{ LocalTime::at($log->created_at)->format('g:i A') }}</time>
                </li>
            @endforeach
        </ul>
    </div>
@endforeach
