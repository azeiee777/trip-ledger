<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>@include('layouts.partials.head')</head>
<body class="!bg-white">
<div @class(['min-h-dvh', 'lg:grid lg:grid-cols-[minmax(0,1fr)_minmax(0,1.05fr)]' => $aside])>
    <div class="flex min-h-dvh flex-col px-5 sm:px-8">
        <header class="flex h-20 shrink-0 items-center">
            <a href="{{ route('home') }}" class="flex items-center gap-3 font-display text-[19px] font-semibold text-slate-900"><x-ui.logo :size="32" />TripLedger</a>
        </header>
        <main class="rise mx-auto flex w-full max-w-[390px] flex-1 flex-col justify-center pb-20 pt-6">
            @if($heading)<h1 class="text-[34px] leading-[1.12]">{{ $heading }}</h1>@endif
            @if($description)<p class="mt-2 text-[15px] text-slate-500">{{ $description }}</p>@endif
            @if(session('status') && session('status') !== 'verification-link-sent')<x-ui.alert tone="success" class="mt-5">{{ session('status') }}</x-ui.alert>@endif
            @if(session('error'))<x-ui.alert tone="danger" class="mt-5">{{ session('error') }}</x-ui.alert>@endif
            <div class="mt-7">{{ $slot }}</div>
        </main>
    </div>
    @if($aside)
    <aside class="hidden p-3 lg:block">
        <div class="cover cover-live sticky top-3 h-[calc(100dvh-24px)] rounded-sheet">
            {!! \App\Support\TripScene::sample('road_trip', 4) !!}
            <div class="absolute inset-0 flex flex-col justify-end bg-gradient-to-t from-navy-950/85 via-navy-950/30 to-transparent p-10 xl:p-14">
                <p class="rise max-w-[15ch] font-display text-[40px] font-semibold leading-[1.08] text-white xl:text-[50px]" style="--i:4">The trip ends. The maths is already done.</p>
                <p class="rise mt-4 max-w-[44ch] text-base leading-relaxed text-white/85" style="--i:5">Everyone sees the same numbers, so nobody has to ask who still owes what.</p>
            </div>
        </div>
    </aside>
    @endif
</div>
</body>
</html>
