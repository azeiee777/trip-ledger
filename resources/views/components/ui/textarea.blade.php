@props(['name', 'id' => null, 'label' => null, 'value' => null, 'hint' => null, 'required' => false, 'optional' => false, 'bag' => 'default', 'wrap' => ''])
@php
$id ??= $name;
$bagErrors = ($errors ?? null)?->getBag($bag);
$invalid = (bool) $bagErrors?->has($name);
if ($bag === 'default' || $bagErrors?->any()) {
    $value = old($name, $value);
}
@endphp
<x-ui.field :$name :$id :$label :$hint :$required :$optional :$bag :class="$wrap">
    <textarea id="{{ $id }}" name="{{ $name }}" @required($required) @if($invalid) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
              {{ $attributes->class(['textarea', 'is-invalid' => $invalid]) }}>{{ $value }}</textarea>
</x-ui.field>
