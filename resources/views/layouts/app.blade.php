<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <script>if (localStorage.getItem('nav') === 'collapsed') document.documentElement.classList.add('nav-collapsed')</script>
    @include('layouts.partials.head')
</head>
<body>
<a href="#main" class="btn btn-primary sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-50">Skip to content</a>

{{-- Desktop sidebar --}}
<aside class="sidebar no-print fixed inset-y-0 left-0 z-30 hidden w-[248px] flex-col border-r border-line bg-canvas lg:flex">
    <a href="{{ route('dashboard') }}" class="flex h-[60px] shrink-0 items-center gap-2.5 px-[18px]" aria-label="TripLedger dashboard">
        <x-ui.logo />
        <span class="nav-label text-base font-semibold tracking-tight text-slate-900">TripLedger</span>
    </a>
    @include('layouts.partials.sidebar')
    <div class="shrink-0 border-t border-line p-3">
        <button type="button" class="nav-link w-full" aria-label="Collapse or expand the sidebar" title="Collapse or expand"
                onclick="localStorage.setItem('nav', document.documentElement.classList.toggle('nav-collapsed') ? 'collapsed' : 'open')">
            <x-ui.icon name="panel-left" /><span class="nav-label">Collapse</span>
        </button>
    </div>
</aside>

<div class="app-shell flex min-h-dvh flex-col lg:pl-[248px]">
    {{-- Top bar: where you are, and the two things people create --}}
    <header class="no-print sticky top-0 z-20 border-b border-line bg-canvas/90 backdrop-blur">
        <div class="mx-auto flex h-[60px] w-full max-w-[1240px] items-center gap-3 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('dashboard') }}" class="lg:hidden" aria-label="TripLedger dashboard"><x-ui.logo /></a>
            <nav class="flex min-w-0 flex-1 items-center gap-1.5 text-[13px]" aria-label="Breadcrumb">
                @foreach($breadcrumbs as $label => $url)
                    <a href="{{ $url }}" class="max-w-[40vw] shrink-0 truncate rounded text-slate-500 hover:text-slate-900">{{ $label }}</a>
                    <x-ui.icon name="chevron-right" :size="14" class="text-slate-300" />
                @endforeach
                <span class="truncate font-medium text-slate-900" aria-current="page">{{ $title }}</span>
            </nav>

            @if(auth()->user()->hasVerifiedEmail())
            <x-ui.menu width="w-64">
                <x-slot:trigger>
                    <button type="button" class="btn btn-secondary btn-sm" aria-haspopup="true" :aria-expanded="open"><x-ui.icon name="plus" :size="16" />New</button>
                </x-slot:trigger>
                <a href="{{ route('trips.create') }}" class="menu-item"><x-ui.icon name="map" />New trip</a>
                @if($navTrips->isNotEmpty())
                    <p class="mt-1 border-t border-line-soft px-2.5 pb-1 pt-2.5 text-xs font-medium text-slate-400">Add an expense to</p>
                    @foreach($navTrips as $navTrip)
                        <a href="{{ route('trips.show', ['trip' => $navTrip, 'tab' => 'expenses', 'add' => 1]) }}" class="menu-item"><x-ui.icon name="receipt-text" /><span class="truncate">{{ $navTrip->name }}</span></a>
                    @endforeach
                @endif
            </x-ui.menu>
            @endif

            <x-ui.menu>
                <x-slot:trigger>
                    <button type="button" class="flex rounded-full" aria-haspopup="true" :aria-expanded="open" aria-label="Account menu"><x-ui.avatar :name="auth()->user()->name" :size="34" /></button>
                </x-slot:trigger>
                <div class="border-b border-line-soft px-2.5 pb-2.5 pt-1.5">
                    <p class="truncate font-medium text-slate-900">{{ auth()->user()->name }}</p>
                    <p class="truncate text-[13px] text-slate-500">{{ auth()->user()->email }}</p>
                </div>
                <a href="{{ route('profile.edit') }}" class="menu-item mt-1"><x-ui.icon name="settings" />Account settings</a>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button type="submit" class="menu-item"><x-ui.icon name="log-out" />Sign out</button>
                </form>
            </x-ui.menu>
        </div>
    </header>

    <main id="main" class="mx-auto w-full max-w-[1240px] flex-1 px-4 pb-28 pt-6 sm:px-6 lg:px-8 lg:pb-12 lg:pt-8">
        {{ $slot }}
    </main>
</div>

{{-- Mobile tab bar --}}
<nav class="no-print fixed inset-x-0 bottom-0 z-30 border-t border-line bg-white pb-[env(safe-area-inset-bottom)] lg:hidden" aria-label="Quick navigation">
    <div class="mx-auto grid h-[60px] max-w-lg grid-cols-5">
        @foreach([
            ['Home', route('dashboard'), 'layout-dashboard', request()->routeIs('dashboard')],
            ['Trips', route('trips.index'), 'map', request()->routeIs('trips.*') && ! request()->routeIs('trips.report')],
            ['Expenses', route('expenses.index'), 'receipt-text', request()->routeIs('expenses.*')],
            ['Settle', route('settlements.index'), 'arrow-left-right', request()->routeIs('settlements.*')],
        ] as [$label, $url, $icon, $here])
            <a href="{{ $url }}" @class(['flex flex-col items-center justify-center gap-1 text-2xs font-medium', 'text-navy-800' => $here, 'text-slate-500' => ! $here]) @if($here) aria-current="page" @endif>
                <x-ui.icon :name="$icon" :size="20" />{{ $label }}
            </a>
        @endforeach
        <button type="button" class="flex flex-col items-center justify-center gap-1 text-2xs font-medium text-slate-500" data-dialog-open="mobile-nav"><x-ui.icon name="menu" :size="20" />More</button>
    </div>
</nav>

<dialog id="mobile-nav" class="drawer" aria-label="Menu">
    <div class="flex h-[60px] shrink-0 items-center justify-between border-b border-line px-4">
        <span class="flex items-center gap-2.5 text-base font-semibold text-slate-900"><x-ui.logo />TripLedger</span>
        <button type="button" class="btn btn-ghost btn-icon" data-dialog-close aria-label="Close"><x-ui.icon name="x" :size="20" /></button>
    </div>
    @include('layouts.partials.sidebar')
    <div class="space-y-0.5 border-t border-line p-3">
        <a href="{{ route('profile.edit') }}" class="nav-link"><x-ui.icon name="settings" />Account settings</a>
        <form method="POST" action="{{ route('logout') }}">@csrf
            <button type="submit" class="nav-link w-full"><x-ui.icon name="log-out" />Sign out</button>
        </form>
    </div>
</dialog>

@include('layouts.partials.toasts')

{{-- One confirmation dialog for every destructive action (see data-confirm in ui.js) --}}
<dialog id="confirm-dialog" class="modal sm:max-w-sm" aria-labelledby="confirm-title">
    <div class="p-5">
        <h2 id="confirm-title" class="text-base font-semibold" data-confirm-title></h2>
        <p class="mt-1.5 text-slate-500" data-confirm-body></p>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" class="btn btn-secondary" data-dialog-close data-autofocus>Cancel</button>
            <button type="button" class="btn btn-danger" data-confirm-accept>Delete</button>
        </div>
    </div>
</dialog>
</body>
</html>
