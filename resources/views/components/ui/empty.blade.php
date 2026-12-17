@props(['icon' => 'inbox', 'title', 'text' => null])
<div {{ $attributes->class('rise flex flex-col items-center px-6 py-14 text-center') }}>
    <span class="mb-4 flex h-14 w-14 items-center justify-center rounded-[18px] bg-accent-50 text-accent-600"><x-ui.icon :name="$icon" :size="24" /></span>
    <p class="font-display text-lg font-semibold text-slate-900">{{ $title }}</p>
    @if($text)<p class="mt-1 max-w-sm text-slate-500">{{ $text }}</p>@endif
    @if(trim($slot))<div class="mt-5 flex flex-wrap justify-center gap-2">{{ $slot }}</div>@endif
</div>
