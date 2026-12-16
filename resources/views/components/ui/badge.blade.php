@props(['tone' => 'neutral', 'dot' => false])
<span {{ $attributes->class(['badge', match ($tone) {
    'info' => 'badge-info', 'success' => 'badge-success', 'warning' => 'badge-warning', 'danger' => 'badge-danger', default => 'badge-neutral',
}]) }}>@if($dot)<span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>@endif{{ $slot }}</span>
