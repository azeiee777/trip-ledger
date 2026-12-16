@props(['name', 'options', 'id' => null, 'label' => null, 'value' => null, 'placeholder' => null, 'hint' => null, 'required' => false, 'optional' => false, 'bag' => 'default', 'wrap' => ''])
@php
$id ??= $name;
$bagErrors = ($errors ?? null)?->getBag($bag);
$invalid = (bool) $bagErrors?->has($name);
if ($bag === 'default' || $bagErrors?->any()) {
    $value = old($name, $value);
}
@endphp
<x-ui.field :$name :$id :$label :$hint :$required :$optional :$bag :class="$wrap">
    <select id="{{ $id }}" name="{{ $name }}" @required($required) @if($invalid) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
            {{ $attributes->class(['select', 'is-invalid' => $invalid]) }}>
        @if($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
        @foreach($options as $key => $text)
            <option value="{{ $key }}" @selected((string) $value === (string) $key)>{{ $text }}</option>
        @endforeach
    </select>
</x-ui.field>
