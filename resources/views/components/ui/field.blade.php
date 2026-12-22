@props(['name', 'id' => null, 'label' => null, 'hint' => null, 'required' => false, 'optional' => false, 'bag' => 'default', 'errorKey' => null])
@php
$id ??= $name;
$message = ($errors ?? null)?->getBag($bag)->first($errorKey ?? $name);
@endphp
<div {{ $attributes->class(['min-w-0']) }}>
    @if($label)
        <label for="{{ $id }}" class="label">{{ $label }}@if($required)<span class="text-danger-600" aria-hidden="true"> *</span>@endif @if($optional)<span class="font-normal text-slate-400">(optional)</span>@endif</label>
    @endif
    {{ $slot }}
    @if($message)
        <p class="error" id="{{ $id }}-error">{{ $message }}</p>
    @elseif($hint)
        <p class="hint" id="{{ $id }}-hint">{{ $hint }}</p>
    @endif
</div>
