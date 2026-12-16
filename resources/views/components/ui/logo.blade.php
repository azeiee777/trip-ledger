@props(['size' => 28])
{{-- Ledger lines that rise like a route: the mark doubles as the favicon --}}
<svg {{ $attributes->merge(['class' => 'shrink-0']) }} width="{{ $size }}" height="{{ $size }}" viewBox="0 0 32 32" fill="none" aria-hidden="true">
    <rect width="32" height="32" rx="8" fill="#182457"/>
    <path d="M8 22.5h16" stroke="#647AC8" stroke-width="2" stroke-linecap="round"/>
    <path d="M8 17.5l5-5 4 4 7-7" stroke="#fff" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"/>
    <circle cx="24" cy="9.5" r="2.25" fill="#12B76A"/>
</svg>
