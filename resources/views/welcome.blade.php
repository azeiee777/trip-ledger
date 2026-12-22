@use('App\Support\TripScene')
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    @include('layouts.partials.head', ['title' => 'TripLedger'])
    <meta name="description" content="Track shared expenses on group trips, split them fairly, and settle up by UPI with a short list of payments. Free for groups.">
    <link rel="canonical" href="{{ url('/') }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="TripLedger · Split the trip, not the group">
    <meta property="og:description" content="Shared expenses for group trips: who paid, who owes, and settling up by UPI.">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:image" content="{{ asset('icons/icon-512.png') }}">
    <meta name="twitter:card" content="summary">
</head>
<body class="!bg-white text-base">
{{-- The hero is a landscape the page starts in --}}
<div class="p-2 sm:p-3">
    <div class="cover cover-live min-h-[640px] rounded-sheet sm:min-h-[720px]">
        {!! TripScene::sample('road_trip', 1) !!}
        <div class="absolute inset-0 bg-gradient-to-b from-navy-950/60 via-navy-950/15 to-navy-950/60"></div>
        <div class="relative flex min-h-[640px] flex-col sm:min-h-[720px]">
            <header class="mx-auto flex h-20 w-full max-w-6xl items-center justify-between gap-2 px-4 sm:gap-4 sm:px-8">
                <a href="{{ route('home') }}" class="flex items-center gap-3 font-display text-xl font-semibold text-white"><x-ui.logo :size="34" />TripLedger</a>
                <nav class="flex items-center gap-1 sm:gap-2" aria-label="Account">
                    <a href="{{ route('login') }}" class="btn text-white hover:bg-white/15 max-sm:px-2.5">Sign in</a>
                    <a href="{{ route('register') }}" class="btn btn-on-navy max-sm:px-3">Create account</a>
                </nav>
            </header>
            <main class="mx-auto flex w-full max-w-6xl flex-1 flex-col justify-center px-5 pb-40 pt-10 sm:px-8">
                @if(session('status'))<x-ui.alert tone="success" class="mb-8 max-w-xl">{{ session('status') }}</x-ui.alert>@endif
                <h1 class="rise max-w-[14ch] text-[46px] leading-[1.02] !text-white sm:text-[76px]" style="--i:2">Split the trip, not the group.</h1>
                <p class="rise mt-5 max-w-[46ch] text-lg leading-relaxed text-white/90" style="--i:3">One shared record of who paid for what. TripLedger splits each expense the way you agreed and tells everyone exactly whom to pay.</p>
                <div class="rise mt-8 flex flex-wrap gap-3" style="--i:4">
                    <a href="{{ route('register') }}" class="btn btn-primary btn-lg">Start a trip</a>
                    <a href="#how" class="btn btn-glass btn-lg">See how it works</a>
                </div>
            </main>
        </div>
    </div>
</div>

<div class="relative z-10 mx-auto -mt-28 max-w-2xl px-5">
    <x-marketing.ledger-example class="rise text-sm" style="--i:5" />
    <p class="mt-4 text-center text-sm text-slate-500">Free to use. Friends can join with a code, no account needed.</p>
</div>

<section class="mx-auto max-w-6xl px-5 py-24 sm:px-8 lg:py-32">
    <h2 class="max-w-[18ch] text-[36px] leading-[1.06] sm:text-[52px]">Every trip has that one complicated bill.</h2>
    <p class="mt-5 max-w-[56ch] text-lg leading-relaxed text-slate-600">Split it however it really happened. Shares always add up to the last paisa.</p>
    <dl class="mt-14 grid grid-cols-1 gap-x-12 gap-y-10 sm:grid-cols-2">
        @foreach([
            ['Equally', 'The hotel, shared by everyone. Untick whoever slept elsewhere.', [25, 25, 25, 25]],
            ['By amount', 'Dinner, where one person had the lobster.', [18, 52, 15, 15]],
            ['By percentage', 'Groceries, when a couple covers half.', [50, 25, 25]],
            ['By car', 'Diesel and tolls, shared only by the people in that car.', [34, 33, 33, 0, 0]],
        ] as [$term, $text, $parts])
            <div class="border-t border-line pt-6">
                <div class="mb-5 flex h-3 gap-1" aria-hidden="true">@foreach($parts as $part)@if($part)<span class="rounded-full {{ ['bg-accent-600', 'bg-navy-400', 'bg-share-500', 'bg-navy-200'][$loop->index] }}" style="width:{{ $part }}%"></span>@else<span class="w-3 rounded-full bg-slate-200"></span>@endif @endforeach</div>
                <dt class="font-display text-2xl font-semibold text-slate-900">{{ $term }}</dt>
                <dd class="mt-1.5 max-w-[40ch] leading-relaxed text-slate-600">{{ $text }}</dd>
            </div>
        @endforeach
    </dl>
</section>

<section class="bg-canvas py-24 lg:py-28" aria-label="Kinds of trips">
    <div class="mx-auto max-w-6xl px-5 sm:px-8">
        <h2 class="max-w-[20ch] text-[36px] leading-[1.06] sm:text-[52px]">Wherever you’re headed.</h2>
        <ul class="mt-12 grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-3">
            @foreach([['road_trip', 6, 'Road trips'], ['flight', 3, 'Flights'], ['pilgrimage', 2, 'Pilgrimages'], ['international', 3, 'Abroad'], ['local', 1, 'City weekends'], ['family', 2, 'Family holidays']] as [$type, $seed, $label])
                <li class="group card card-link p-2"><div class="cover h-32 rounded-[13px] sm:h-48">{!! TripScene::sample($type, $seed) !!}</div><p class="px-3 pb-2 pt-3 font-display text-lg font-semibold text-slate-900">{{ $label }}</p></li>
            @endforeach
        </ul>
    </div>
</section>

<section id="how" class="mx-auto max-w-6xl scroll-mt-8 px-5 py-24 sm:px-8 lg:py-32">
    <h2 class="max-w-[16ch] text-[36px] leading-[1.06] sm:text-[52px]">From first booking to last payment</h2>
    <ol class="mt-14 grid grid-cols-1 gap-x-10 gap-y-10 md:grid-cols-2 lg:grid-cols-4">
        @foreach([
            ['Create the trip', 'Name it, add dates, and plan the stops along the way.'],
            ['Bring the group', 'Pick people you’ve travelled with before or type a new name. They don’t need an account.'],
            ['Record as you go', 'Anyone can add an expense. You approve it before it counts.'],
            ['Settle up', 'Pay by UPI, cash or bank transfer and tick it off, person by person.'],
        ] as [$step, $text])
            <li><span class="font-display text-[44px] font-semibold leading-none text-accent-600">{{ $loop->iteration }}</span><h3 class="mt-3 text-xl">{{ $step }}</h3><p class="mt-1.5 leading-relaxed text-slate-600">{{ $text }}</p></li>
        @endforeach
    </ol>
</section>

<section class="bg-canvas py-24 lg:py-28" aria-labelledby="features">
    <div class="mx-auto max-w-6xl px-5 sm:px-8">
        <h2 id="features" class="max-w-[18ch] text-[36px] leading-[1.06] sm:text-[52px]">Everything the trip treasurer needs.</h2>
        <ul class="mt-14 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach([
                ['smartphone', 'Pay by UPI in one tap', 'Everyone sees exactly whom to pay. The button opens their UPI app with the amount filled in.'],
                ['camera', 'Receipts on every bill', 'Snap the bill when you pay. Everyone on the trip can check it later.'],
                ['wallet', 'Budgets that warn early', 'Set a budget for the trip and watch what is left for each person.'],
                ['bell', 'Polite reminders', 'Nudge whoever still owes you by email, with a pay button. Once a day at most.'],
                ['file-text', 'Statements for anyone', 'A PDF or spreadsheet of every expense and payment for one person, one trip or all of them.'],
                ['search', 'Find anything fast', 'Search every trip, person and expense from anywhere with Ctrl K.'],
                ['circle-check', 'Approvals', 'Members add expenses; the organiser approves them before they count.'],
                ['users', 'No account needed', 'Add friends by name. They can join later and see their own balance.'],
                ['download', 'Installs like an app', 'Add TripLedger to your phone’s home screen. It opens full screen.'],
            ] as [$icon, $title, $text])
                <li class="card p-6"><span class="tile size-11 !bg-accent-50 !text-accent-600"><x-ui.icon :name="$icon" :size="20" /></span><h3 class="mt-4 text-lg">{{ $title }}</h3><p class="mt-1.5 leading-relaxed text-slate-600">{{ $text }}</p></li>
            @endforeach
        </ul>
    </div>
</section>

<section class="mx-auto max-w-6xl px-5 py-24 sm:px-8 lg:py-32" aria-labelledby="trust">
    <div class="grid gap-12 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.1fr)] lg:items-center">
        <div>
            <h2 id="trust" class="max-w-[16ch] text-[36px] leading-[1.06] sm:text-[52px]">Money maths you can trust.</h2>
            <p class="mt-5 max-w-[48ch] text-lg leading-relaxed text-slate-600">Every amount is worked out in whole paise, so shares always add up and every trip’s balances come to exactly zero.</p>
        </div>
        <ul class="grid gap-5 sm:grid-cols-2">
            @foreach([
                ['shield-check', 'Two-step sign-in', 'Protect your account with a code from an authenticator app.'],
                ['database', 'Backed up', 'The database is backed up regularly, and before every update.'],
                ['lock', 'Private by default', 'Only people on a trip see it. Receipts are never public.'],
                ['eye-off', 'No ads, no tracking', 'Your data is not sold or shared with advertisers.'],
            ] as [$icon, $title, $text])
                <li class="border-t border-line pt-5"><x-ui.icon :name="$icon" :size="22" class="text-accent-600" /><h3 class="mt-3 text-lg">{{ $title }}</h3><p class="mt-1 leading-relaxed text-slate-600">{{ $text }}</p></li>
            @endforeach
        </ul>
    </div>
</section>

<section id="pricing" class="bg-canvas py-24 lg:py-28" aria-labelledby="pricing-title">
    <div class="mx-auto max-w-6xl px-5 sm:px-8">
        <h2 id="pricing-title" class="max-w-[18ch] text-[36px] leading-[1.06] sm:text-[52px]">Free while we grow.</h2>
        <p class="mt-5 max-w-[56ch] text-lg leading-relaxed text-slate-600">Every feature is free during early access, with unlimited trips and people. Paid plans will add more, never take away what you have.</p>
        <div class="mt-12 grid gap-5 lg:grid-cols-3">
            <div class="card relative p-7 ring-2 ring-accent-600">
                <x-ui.badge tone="info" class="absolute right-6 top-6">Now</x-ui.badge>
                <h3 class="text-xl">Free</h3>
                <p class="mt-2 font-display text-[40px] font-semibold leading-none text-slate-900">₹0</p>
                <p class="mt-2 text-slate-500">For friends and families</p>
                <ul class="mt-6 space-y-2.5">
                    @foreach(['Unlimited trips and people', 'Every way of splitting', 'UPI payments and reminders', 'Receipts, budgets and statements', 'Two-step sign-in'] as $item)
                        <li class="flex gap-2.5"><x-ui.icon name="check" :size="18" class="mt-0.5 text-success-600" />{{ $item }}</li>
                    @endforeach
                </ul>
                <a href="{{ route('register') }}" class="btn btn-primary btn-lg mt-8 w-full">Create a free account</a>
            </div>
            @foreach([
                ['Pro', 'For people who travel often', ['Trips in other currencies', 'Scan a bill to fill in the expense', 'Recurring trip templates', 'Priority help']],
                ['Business', 'For tour organisers, clubs and colleges', ['Your own branded trip pages', 'Collect payments from travellers', 'GST invoices', 'Team members and roles']],
            ] as [$plan, $for, $items])
                <div class="card p-7">
                    <h3 class="text-xl">{{ $plan }}</h3>
                    <p class="mt-2 font-display text-[28px] font-semibold leading-[1.43] text-slate-400">Coming soon</p>
                    <p class="mt-2 text-slate-500">{{ $for }}</p>
                    <ul class="mt-6 space-y-2.5 text-slate-600">
                        @foreach($items as $item)
                            <li class="flex gap-2.5"><x-ui.icon name="sparkles" :size="18" class="mt-0.5 text-slate-400" />{{ $item }}</li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="mx-auto max-w-3xl px-5 py-24 sm:px-8 lg:py-28" aria-labelledby="faq">
    <h2 id="faq" class="text-[36px] leading-[1.06] sm:text-[44px]">Questions</h2>
    <div class="mt-10 divide-y divide-line border-y border-line">
        @foreach([
            ['Does everyone need an account?', 'No. Add friends by name. They can create an account later, from an invite, to see their own balance and add expenses.'],
            ['Does TripLedger handle the money?', 'No. You pay each other by UPI, cash or bank transfer, and record it. TripLedger works out who pays whom so there are as few payments as possible.'],
            ['What if someone added a wrong expense?', 'The organiser approves expenses before they count, and can edit or delete them. Every change is kept in the trip’s activity.'],
            ['Can I use it on my phone?', 'Yes. It is made for phones first, and you can add it to your home screen so it opens like an app.'],
            ['Is my data safe?', 'Trips are private to the people on them, the database is backed up regularly, and you can turn on two-step sign-in. Read the privacy page for details.'],
        ] as [$q, $a])
            <details class="group py-5">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-lg font-medium text-slate-900">{{ $q }}<x-ui.icon name="chevron-down" :size="20" class="text-slate-400 transition-transform group-open:rotate-180" /></summary>
                <p class="mt-3 leading-relaxed text-slate-600">{{ $a }}</p>
            </details>
        @endforeach
    </div>
</section>

<div class="p-2 pt-0 sm:p-3 sm:pt-0">
    <section class="panel !rounded-sheet">
        <div class="contours drift absolute inset-0 opacity-[0.08]" aria-hidden="true"></div>
        <div class="relative mx-auto flex max-w-6xl flex-wrap items-end justify-between gap-x-12 gap-y-8 px-5 py-20 sm:px-8 lg:py-24">
            <div><h2 class="max-w-[14ch] text-[40px] leading-[1.04] !text-white sm:text-[60px]">Where are you going next?</h2><p class="mt-4 text-lg">Set up the trip now and add the first booking to it.</p></div>
            <a href="{{ route('register') }}" class="btn btn-on-navy btn-lg">Create a free account</a>
        </div>
    </section>
</div>

<footer class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-5 py-8 text-sm text-slate-500 sm:px-8">
    <p>© {{ date('Y') }} TripLedger</p>
    <p class="flex flex-wrap gap-x-5 gap-y-2"><a href="#pricing" class="hover:text-slate-900">Pricing</a><a href="{{ route('privacy') }}" class="hover:text-slate-900">Privacy</a><a href="{{ route('terms') }}" class="hover:text-slate-900">Terms</a><a href="{{ route('login') }}" class="hover:text-slate-900">Sign in</a><a href="{{ route('register') }}" class="hover:text-slate-900">Create account</a></p>
</footer>
</body>
</html>
