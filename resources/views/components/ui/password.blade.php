@props(['name', 'id' => null, 'bag' => 'default'])
@php $id ??= $name; $message = $errors->getBag($bag)->first($name); @endphp
<div x-data="{ shown: false }" class="relative">
    <input id="{{ $id }}" name="{{ $name }}" type="password" :type="shown ? 'text' : 'password'" required @if($message) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif {{ $attributes->class(['input pr-11', 'is-invalid' => $message]) }}>
    <button type="button" class="absolute inset-y-0 right-0 flex w-10 items-center justify-center rounded-control text-slate-400 hover:text-slate-700" @click="shown = ! shown" :aria-label="shown ? 'Hide password' : 'Show password'" :aria-pressed="shown">
        <span x-show="! shown"><x-ui.icon name="eye" :size="17" /></span><span x-show="shown" x-cloak><x-ui.icon name="eye-off" :size="17" /></span>
    </button>
</div>
@if($message)<p class="error" id="{{ $id }}-error">{{ $message }}</p>@endif
