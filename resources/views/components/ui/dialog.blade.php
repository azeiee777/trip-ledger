@props(['id', 'title', 'description' => null, 'variant' => 'modal', 'open' => false, 'width' => 'sm:max-w-md'])
<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title" @if($open) data-open-on-load @endif
        {{ $attributes->class([$variant === 'drawer' ? 'drawer' : 'modal '.$width]) }}>
    <div class="flex items-start justify-between gap-4 border-b border-line-soft px-5 py-4">
        <div class="min-w-0">
            <h2 id="{{ $id }}-title" class="text-base font-semibold">{{ $title }}</h2>
            @if($description)<p class="mt-0.5 text-[13px] text-slate-500">{{ $description }}</p>@endif
        </div>
        <button type="button" class="btn btn-ghost btn-icon btn-sm -mr-2 -mt-0.5" data-dialog-close aria-label="Close"><x-ui.icon name="x" /></button>
    </div>
    {{ $slot }}
</dialog>
