@props(['icon' => 'inbox', 'title', 'text' => null])
<div {{ $attributes->class('flex flex-col items-center px-6 py-14 text-center') }}>
    <span class="mb-4 flex h-11 w-11 items-center justify-center rounded-card border border-line bg-white text-slate-400 shadow-card"><x-ui.icon :name="$icon" :size="20" /></span>
    <p class="font-semibold text-slate-900">{{ $title }}</p>
    @if($text)<p class="mt-1 max-w-sm text-slate-500">{{ $text }}</p>@endif
    @if(trim($slot))<div class="mt-5 flex flex-wrap justify-center gap-2">{{ $slot }}</div>@endif
</div>
