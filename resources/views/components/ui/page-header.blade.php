@props(['title', 'description' => null])
<header {{ $attributes->class('rise mb-7 flex flex-wrap items-start justify-between gap-x-6 gap-y-4') }}>
    <div class="min-w-0">
        <h1 class="text-[28px] leading-9 sm:text-[32px] sm:leading-10">{{ $title }}</h1>
        @if($description)<p class="mt-0.5 max-w-2xl text-slate-500">{{ $description }}</p>@endif
        {{ $slot }}
    </div>
    @isset($actions)<div class="no-print flex min-w-0 max-w-full flex-wrap items-center gap-2">{{ $actions }}</div>@endisset
</header>
