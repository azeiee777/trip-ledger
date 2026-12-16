<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>@include('layouts.partials.head')</head>
<body class="bg-white">
<div @class(['min-h-dvh', 'lg:grid lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]' => $aside])>
    <div class="flex min-h-dvh flex-col px-5 sm:px-8">
        <header class="flex h-[72px] shrink-0 items-center">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-base font-semibold tracking-tight text-slate-900"><x-ui.logo />TripLedger</a>
        </header>
        <main class="mx-auto flex w-full max-w-[380px] flex-1 flex-col justify-center pb-[72px] pt-6">
            @if($heading)<h1 class="text-2xl font-semibold">{{ $heading }}</h1>@endif
            @if($description)<p class="mt-1.5 text-[15px] text-slate-500">{{ $description }}</p>@endif
            @if(session('status') && session('status') !== 'verification-link-sent')<x-ui.alert tone="success" class="mt-5">{{ session('status') }}</x-ui.alert>@endif
            @if(session('error'))<x-ui.alert tone="danger" class="mt-5">{{ session('error') }}</x-ui.alert>@endif
            <div class="mt-7">{{ $slot }}</div>
        </main>
    </div>
    @if($aside)
    <aside class="relative hidden overflow-hidden bg-navy-900 lg:flex lg:items-center lg:justify-center lg:p-12">
        <div class="w-full max-w-md">
            <p class="text-[28px] font-semibold leading-[1.2] tracking-tight text-white" style="text-wrap:balance">Everyone sees the same numbers, so nobody has to ask.</p>
            <x-marketing.ledger-example class="mt-8" />
        </div>
    </aside>
    @endif
</div>
</body>
</html>
