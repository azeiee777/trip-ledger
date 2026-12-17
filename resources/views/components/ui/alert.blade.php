@props(['tone' => 'info', 'title' => null])
@php
[$box, $mark, $icon] = match ($tone) {
    'success' => ['bg-success-50', 'text-success-600', 'circle-check'],
    'warning' => ['bg-warning-50', 'text-warning-600', 'triangle-alert'],
    'danger' => ['bg-danger-50', 'text-danger-600', 'circle-alert'],
    default => ['bg-accent-50', 'text-accent-600', 'info'],
};
@endphp
<div {{ $attributes->class(['rise flex gap-3 rounded-card px-5 py-4 text-slate-700', $box]) }} @if($tone === 'danger') role="alert" @endif>
    <x-ui.icon :name="$icon" :class="'mt-px '.$mark" />
    <div class="min-w-0 flex-1">
        @if($title)<p class="font-medium text-slate-900">{{ $title }}</p>@endif
        {{ $slot }}
    </div>
    @isset($action)<div class="shrink-0">{{ $action }}</div>@endisset
</div>
