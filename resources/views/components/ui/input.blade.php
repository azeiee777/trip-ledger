@props(['name', 'id' => null, 'label' => null, 'type' => 'text', 'value' => null, 'hint' => null, 'required' => false, 'optional' => false, 'bag' => 'default', 'prefix' => null, 'wrap' => ''])
@php
$id ??= $name;
$bagErrors = ($errors ?? null)?->getBag($bag);
$invalid = (bool) $bagErrors?->has($name);
// Several forms on a page share field names, so old input only belongs to the form that failed
if ($type !== 'password' && ($bag === 'default' || $bagErrors?->any())) {
    $value = old($name, $value);
}
@endphp
<x-ui.field :$name :$id :$label :$hint :$required :$optional :$bag :class="$wrap">
    <div class="relative">
        @if($prefix)<span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400" aria-hidden="true">{{ $prefix }}</span>@endif
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" @if($type !== 'password') value="{{ $value }}" @endif
               @required($required) @if($invalid) aria-invalid="true" @endif
               @if($invalid || $hint) aria-describedby="{{ $id }}-{{ $invalid ? 'error' : 'hint' }}" @endif
               {{ $attributes->class(['input', 'is-invalid' => $invalid, 'pl-7' => $prefix]) }}>
    </div>
</x-ui.field>
