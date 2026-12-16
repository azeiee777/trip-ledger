@props(['column', 'filters', 'numeric' => false])
{{-- Sortable table heading: a plain link, so sorting works with every other filter --}}
@php
$current = $filters->sort === $column;
$next = $current ? ($filters->direction === 'asc' ? 'desc' : 'asc') : ($column === 'title' ? 'asc' : 'desc');
@endphp
<th {{ $attributes->class(['num' => $numeric]) }} @if($current) aria-sort="{{ $filters->direction === 'asc' ? 'ascending' : 'descending' }}" @endif>
    <a href="{{ request()->fullUrlWithQuery(['sort' => $column, 'dir' => $next, 'page' => null]) }}" @class(['inline-flex items-center gap-1 rounded hover:text-slate-900', 'text-slate-900' => $current])>
        {{ $slot }}<x-ui.icon :name="$current ? ($filters->direction === 'asc' ? 'arrow-up' : 'arrow-down') : 'chevrons-up-down'" :size="13" @class(['text-slate-400' => ! $current]) />
    </a>
</th>
