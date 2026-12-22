@props(['title', 'updated'])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.partials.head', ['title' => $title])
    <meta name="robots" content="index, follow">
</head>
<body class="!bg-white">
<header class="mx-auto flex h-20 max-w-3xl items-center justify-between px-5 sm:px-8">
    <a href="{{ route('home') }}" class="flex items-center gap-3 font-display text-[19px] font-semibold text-slate-900"><x-ui.logo :size="32" />TripLedger</a>
    <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="btn btn-secondary btn-sm">{{ auth()->check() ? 'Open TripLedger' : 'Sign in' }}</a>
</header>
<main class="mx-auto max-w-3xl px-5 pb-24 pt-8 sm:px-8">
    <h1 class="text-[38px] leading-tight sm:text-[48px]">{{ $title }}</h1>
    <p class="mt-2 text-slate-500">Last updated {{ $updated }}</p>
    <div class="legal mt-10 space-y-4 text-[15px] leading-relaxed text-slate-700 [&_h2]:!mt-10 [&_h2]:font-display [&_h2]:text-2xl [&_h2]:font-semibold [&_h2]:text-slate-900 [&_li]:ml-5 [&_li]:list-disc [&_li]:pl-1 [&_ul]:space-y-1.5">
        {{ $slot }}
    </div>
</main>
<footer class="mx-auto flex max-w-3xl flex-wrap gap-5 border-t border-line px-5 py-8 text-sm text-slate-500 sm:px-8">
    <a href="{{ route('home') }}" class="hover:text-slate-900">Home</a>
    <a href="{{ route('privacy') }}" class="hover:text-slate-900">Privacy</a>
    <a href="{{ route('terms') }}" class="hover:text-slate-900">Terms</a>
</footer>
</body>
</html>
