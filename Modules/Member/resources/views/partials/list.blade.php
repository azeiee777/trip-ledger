@php $link = fn (array $change = []) => array_filter([...['q' => $search, 'show' => $filter, 'sort' => $sort === 'balance' ? null : $sort], ...$change]); @endphp
<div class="card flex flex-col overflow-hidden lg:max-h-[calc(100dvh-112px)]">
    <div class="space-y-3 p-4 pb-3">
        <div class="flex items-center justify-between gap-3 pl-1">
            <h2 class="text-[22px]">People <span class="tnum text-base font-medium text-slate-400">{{ $counts[''] }}</span></h2>
            <button type="button" class="btn btn-primary btn-sm" data-dialog-open="add-person"><x-ui.icon name="user-plus" :size="16" />Add</button>
        </div>
        <form method="GET" action="{{ route('people.index') }}" class="flex gap-2" role="search">
            @if($filter)<input type="hidden" name="show" value="{{ $filter }}">@endif
            <div class="relative flex-1">
                <x-ui.icon name="search" :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
                <input type="search" name="q" value="{{ $search }}" placeholder="Search name or city" aria-label="Search people" class="input input-sm pl-9">
            </div>
            <x-ui.menu width="w-48">
                <x-slot:trigger><button type="button" class="btn btn-secondary btn-icon !h-[38px] !w-[38px]" aria-haspopup="true" :aria-expanded="open" aria-label="Sort people" title="Sort"><x-ui.icon name="sliders-horizontal" :size="16" /></button></x-slot:trigger>
                @foreach($sorts as $key => $label)
                    <a href="{{ route('people.index', $link(['sort' => $key === 'balance' ? null : $key])) }}" class="menu-item"><span class="flex-1">{{ $label }}</span>@if($sort === $key)<x-ui.icon name="check" :size="16" class="!text-accent-600" />@endif</a>
                @endforeach
            </x-ui.menu>
        </form>
        <div class="segmented w-full">
            @foreach(['' => 'All'] + $filters as $key => $label)
                @if($key === '' || $counts[$key])
                    <a href="{{ route('people.index', $link(['show' => $key])) }}" class="segment !px-2.5" @if((string) $filter === $key) aria-current="true" @endif>{{ $label }}</a>
                @endif
            @endforeach
        </div>
    </div>

    @if($rows->isEmpty())
        <p class="px-6 py-12 text-center text-slate-500">{{ $counts[''] ? 'Nobody matches.' : 'Nobody here yet. Add someone, or create a trip and bring them along.' }}</p>
    @else
        <ul class="min-h-0 flex-1 overflow-y-auto px-2 pb-2" data-keep-scroll="people">
            @foreach($rows as $row)
                @php $here = $person && $row->person->is($person); @endphp
                <li @class(['rise' => ! $person]) style="--i:{{ min($loop->index, 12) }}">
                    <a href="{{ route('people.show', ['person' => $row->person] + $link()) }}" @class(['flex items-center gap-3 rounded-[14px] px-3 py-2.5 transition-colors duration-200', 'bg-accent-50' => $here, 'hover:bg-slate-50' => ! $here]) @if($here) aria-current="page" @endif>
                        <x-ui.avatar :name="$row->person->name" :size="42" :style="$here ? '' : 'view-transition-name:person-'.$row->person->id" />
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-medium text-slate-900">{{ $row->person->name }}</span>
                            <span class="block truncate text-[13px] text-slate-500">{{ $row->trips ? $row->trips.' '.Str::plural('trip', $row->trips) : 'No trips yet' }}</span>
                        </span>
                        @if($row->net != 0)
                            <span class="shrink-0 text-right"><x-ui.money :value="abs($row->net)" :class="'tnum block font-medium '.($row->net > 0 ? 'text-success-600' : 'text-danger-600')" /><span class="block text-xs text-slate-500">{{ $row->net > 0 ? 'gets back' : 'owes' }}</span></span>
                        @elseif($row->trips && $row->share > 0)
                            <x-ui.icon name="circle-check" :size="18" class="text-success-500" />
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</div>
