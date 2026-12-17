@props(['names', 'max' => 4, 'size' => 26])
@php $names = collect($names); @endphp
<span {{ $attributes->class('stack flex items-center') }} title="{{ $names->implode(', ') }}">
    <span class="sr-only">{{ $names->implode(', ') }}</span>
    @foreach($names->take($max) as $name)
        <x-ui.avatar :name="$name" :size="$size" @class(['ring-2 ring-white', '-ml-2' => ! $loop->first]) />
    @endforeach
    @if($names->count() > $max)
        <span class="-ml-1.5 inline-flex items-center justify-center rounded-full bg-slate-100 px-1.5 text-2xs font-medium text-slate-600 ring-2 ring-white" style="height:{{ $size }}px;min-width:{{ $size }}px" aria-hidden="true">+{{ $names->count() - $max }}</span>
    @endif
</span>
