<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <script>if (localStorage.getItem('nav') === 'collapsed') document.documentElement.classList.add('nav-collapsed')</script>
    @include('layouts.partials.head')
    @include('layouts.partials.prefetch')
</head>
<body class="app">
<a href="#main" class="btn btn-primary sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-50">Skip to content</a>
<div id="page-progress" aria-hidden="true"></div>
<div class="app-frame no-print" aria-hidden="true"></div>

{{-- Desktop sidebar, sitting on the frame --}}
<aside class="sidebar no-print fixed inset-y-0 left-0 z-30 hidden w-[252px] flex-col bg-navy-900 lg:flex">
    <div class="nav-top">
        <a href="{{ route('dashboard') }}" class="flex min-w-0 flex-1 items-center gap-3 rounded-[10px]" aria-label="TripLedger dashboard">
            <x-ui.logo :size="32" />
            <span class="nav-label font-display text-[19px] font-semibold text-white">TripLedger</span>
        </a>
        <button type="button" class="nav-toggle" aria-label="Collapse or expand the sidebar" title="Collapse or expand"
                onclick="localStorage.setItem('nav', document.documentElement.classList.toggle('nav-collapsed') ? 'collapsed' : 'open')"><x-ui.icon name="panel-left" :size="18" /></button>
    </div>
    @include('layouts.partials.sidebar')
    <div class="nav-foot">
        @can('admin')<a href="{{ route('admin') }}" class="nav-link" @if(request()->routeIs('admin')) aria-current="page" @endif title="Owner console"><x-ui.icon name="gauge" :size="19" /><span class="nav-label">Owner console</span></a>@endcan
        <a href="{{ route('profile.edit') }}" class="nav-link" @if(request()->routeIs('profile.edit')) aria-current="page" @endif title="Account settings"><x-ui.icon name="settings" :size="19" /><span class="nav-label">Account settings</span></a>
    </div>
</aside>

<div class="app-shell flex min-h-dvh flex-col lg:pb-2.5 lg:pr-2.5 lg:pt-2.5">
    {{-- Top bar: where you are, and what people create --}}
    <header class="app-top no-print sticky top-0 z-20 bg-canvas/85 backdrop-blur-xl lg:rounded-t-sheet">
        <div class="mx-auto flex h-16 w-full max-w-[1240px] items-center gap-3 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('dashboard') }}" class="lg:hidden" aria-label="TripLedger dashboard"><x-ui.logo :size="32" /></a>
            <nav class="flex min-w-0 flex-1 items-center gap-1.5 text-[13px]" aria-label="Breadcrumb">
                @foreach($breadcrumbs as $label => $url)
                    <a href="{{ $url }}" class="max-w-[40vw] shrink-0 truncate rounded text-slate-500 transition-colors hover:text-slate-900">{{ $label }}</a>
                    <x-ui.icon name="chevron-right" :size="14" class="text-slate-300" />
                @endforeach
                <span class="truncate font-medium text-slate-900" aria-current="page">{{ $title }}</span>
            </nav>

            @if(auth()->user()->hasVerifiedEmail())
            <button type="button" class="btn btn-ghost btn-sm max-sm:btn-icon gap-2 text-slate-500 sm:border sm:border-line sm:bg-white/70" data-dialog-open="quick-search" aria-label="Search" title="Search (Ctrl+K)">
                <x-ui.icon name="search" :size="16" /><span class="hidden sm:inline">Search</span><kbd class="hidden rounded border border-line px-1.5 text-[11px] font-medium text-slate-400 md:inline">Ctrl K</kbd>
            </button>
            <x-ui.menu width="w-64">
                <x-slot:trigger>
                    <button type="button" class="btn btn-secondary btn-sm" aria-haspopup="true" :aria-expanded="open"><x-ui.icon name="plus" :size="16" />New</button>
                </x-slot:trigger>
                <a href="{{ route('trips.create') }}" class="menu-item"><x-ui.icon name="map" />New trip</a>
                <a href="{{ route('people.index', ['add' => 1]) }}" class="menu-item"><x-ui.icon name="user-plus" />New person</a>
                @if($navTrips->isNotEmpty())
                    <p class="mt-1 border-t border-line-soft px-2.5 pb-1 pt-2.5 text-xs font-medium text-slate-500">Add an expense to</p>
                    @foreach($navTrips as $navTrip)
                        <a href="{{ route('trips.show', ['trip' => $navTrip, 'tab' => 'expenses', 'add' => 1]) }}" class="menu-item"><x-ui.icon name="receipt-text" /><span class="truncate">{{ $navTrip->name }}</span></a>
                    @endforeach
                @endif
            </x-ui.menu>
            @endif

            <x-ui.menu>
                <x-slot:trigger>
                    <button type="button" class="flex rounded-full transition-transform duration-300 ease-glide hover:scale-105" aria-haspopup="true" :aria-expanded="open" aria-label="Account menu"><x-ui.avatar :name="auth()->user()->name" :size="36" /></button>
                </x-slot:trigger>
                <div class="border-b border-line-soft px-2.5 pb-2.5 pt-1.5">
                    <p class="truncate font-medium text-slate-900">{{ auth()->user()->name }}</p>
                    <p class="truncate text-[13px] text-slate-500">{{ auth()->user()->email }}</p>
                </div>
                <a href="{{ route('profile.edit') }}" class="menu-item mt-1"><x-ui.icon name="settings" />Account settings</a>
                @can('admin')<a href="{{ route('admin') }}" class="menu-item"><x-ui.icon name="gauge" />Owner console</a>@endcan
                <button type="button" class="menu-item" data-install hidden><x-ui.icon name="download" />Install the app</button>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button type="submit" class="menu-item"><x-ui.icon name="log-out" />Sign out</button>
                </form>
            </x-ui.menu>
        </div>
    </header>

    <main id="main" class="mx-auto w-full max-w-[1240px] flex-1 px-4 pb-32 pt-5 sm:px-6 lg:px-8 lg:pb-14 lg:pt-6">
        {{ $slot }}
    </main>
</div>

{{-- Mobile tab bar: floats above the page --}}
<nav class="no-print fixed inset-x-3 bottom-[max(0.75rem,env(safe-area-inset-bottom))] z-30 rounded-[22px] bg-navy-900 shadow-pop lg:hidden" aria-label="Quick navigation">
    <div class="mx-auto grid h-16 max-w-lg grid-cols-5 px-1.5">
        @foreach([
            ['Home', route('dashboard'), 'layout-dashboard', request()->routeIs('dashboard')],
            ['Trips', route('trips.index'), 'map', request()->routeIs('trips.*', 'expenses.*')],
            ['People', route('people.index'), 'users', request()->routeIs('people.*')],
            ['Settle', route('settlements.index'), 'arrow-left-right', request()->routeIs('settlements.*')],
        ] as [$label, $url, $icon, $here])
            <a href="{{ $url }}" @class(['relative isolate flex flex-col items-center justify-center gap-1 text-2xs font-medium transition-colors', 'text-white' => $here, 'text-[#A9B2D6]' => ! $here]) @if($here) aria-current="page" @endif>
                @if($here)<span class="absolute inset-x-1 inset-y-1.5 -z-10 rounded-[16px] bg-white/[0.13]" style="view-transition-name: tabbar-pill" aria-hidden="true"></span>@endif
                <x-ui.icon :name="$icon" :size="20" />{{ $label }}
            </a>
        @endforeach
        <button type="button" class="flex flex-col items-center justify-center gap-1 text-2xs font-medium text-[#A9B2D6]" data-dialog-open="mobile-nav"><x-ui.icon name="menu" :size="20" />More</button>
    </div>
</nav>

<dialog id="mobile-nav" class="drawer !bg-navy-900" aria-label="Menu">
    <div class="nav-top">
        <span class="flex flex-1 items-center gap-3 font-display text-[19px] font-semibold text-white"><x-ui.logo :size="32" />TripLedger</span>
        <button type="button" class="nav-toggle !size-10" data-dialog-close aria-label="Close"><x-ui.icon name="x" :size="20" /></button>
    </div>
    @include('layouts.partials.sidebar')
    <div class="nav-foot">
        <button type="button" class="nav-link w-full" data-install hidden><x-ui.icon name="download" :size="19" />Install the app</button>
        <button type="button" class="nav-link w-full" data-install-ios hidden data-dialog-open="install-ios" data-dialog-close><x-ui.icon name="smartphone" :size="19" />Add to Home Screen</button>
        @can('admin')<a href="{{ route('admin') }}" class="nav-link" @if(request()->routeIs('admin')) aria-current="page" @endif><x-ui.icon name="gauge" :size="19" />Owner console</a>@endcan
        <a href="{{ route('profile.edit') }}" class="nav-link" @if(request()->routeIs('profile.edit')) aria-current="page" @endif><x-ui.icon name="settings" :size="19" />Account settings</a>
        <form method="POST" action="{{ route('logout') }}">@csrf
            <button type="submit" class="nav-link w-full"><x-ui.icon name="log-out" :size="19" />Sign out</button>
        </form>
    </div>
</dialog>

@include('layouts.partials.toasts')

<x-ui.dialog id="install-ios" title="Add TripLedger to your Home Screen">
    <ol class="list-decimal space-y-2 px-6 pb-6 pl-11 pt-3 text-slate-600">
        <li>Tap the Share button <x-ui.icon name="share" :size="16" class="inline -mt-1 text-accent-600" /> at the bottom of Safari.</li>
        <li>Scroll down and tap <span class="font-medium text-slate-900">Add to Home Screen</span>.</li>
        <li>Tap <span class="font-medium text-slate-900">Add</span>. TripLedger opens full screen, like an app.</li>
    </ol>
</x-ui.dialog>
@if(auth()->user()->hasVerifiedEmail())@include('layouts.partials.search')@endif

{{-- One confirmation dialog for every destructive action (see data-confirm in ui.js) --}}
<dialog id="confirm-dialog" class="modal sm:max-w-sm" aria-labelledby="confirm-title">
    <div class="p-6">
        <h2 id="confirm-title" class="text-xl" data-confirm-title></h2>
        <p class="mt-2 text-slate-500" data-confirm-body></p>
        <div class="mt-6 flex justify-end gap-2">
            <button type="button" class="btn btn-secondary" data-dialog-close data-autofocus>Cancel</button>
            <button type="button" class="btn btn-danger" data-confirm-accept>Delete</button>
        </div>
    </div>
</dialog>
</body>
</html>
