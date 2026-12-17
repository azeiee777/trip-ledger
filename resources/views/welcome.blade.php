<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    @include('layouts.partials.head', ['title' => 'TripLedger'])
    <meta name="description" content="Track shared expenses on group trips, split them fairly, and settle up with a short list of payments.">
</head>
<body class="bg-white text-base">
<header class="mx-auto flex h-[72px] max-w-6xl items-center justify-between gap-2 px-5 sm:gap-4 sm:px-8">
    <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-lg font-semibold tracking-tight text-slate-900"><x-ui.logo :size="30" />TripLedger</a>
    <nav class="flex items-center gap-1 sm:gap-2" aria-label="Account">
        <a href="{{ route('login') }}" class="btn btn-ghost max-sm:px-2.5">Sign in</a>
        <a href="{{ route('register') }}" class="btn btn-primary max-sm:px-3">Create account</a>
    </nav>
</header>

<main>
    @if(session('status'))<div class="mx-auto max-w-6xl px-5 sm:px-8"><x-ui.alert tone="success">{{ session('status') }}</x-ui.alert></div>@endif

    <section class="mx-auto grid grid-cols-1 max-w-6xl items-center gap-x-16 gap-y-12 px-5 pb-20 pt-12 sm:px-8 sm:pt-20 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)] lg:pb-28">
        <div>
            <h1 class="text-[40px] font-semibold leading-[1.08] tracking-[-0.03em] sm:text-[56px]">Travel together. Settle up without the spreadsheet.</h1>
            <p class="mt-5 max-w-[52ch] text-lg leading-relaxed text-slate-600">TripLedger keeps one shared record of who paid for what on your trip, splits each expense the way you agreed, and tells everyone exactly whom to pay.</p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('register') }}" class="btn btn-primary btn-lg">Start a trip</a>
                <a href="#how" class="btn btn-secondary btn-lg">See how it works</a>
            </div>
            <p class="mt-4 text-sm text-slate-500">Free to use. Friends can join with a code, no account needed.</p>
        </div>
        <x-marketing.ledger-example class="text-sm" />
    </section>

    <section class="border-y border-line bg-canvas">
        <div class="mx-auto max-w-6xl px-5 py-20 sm:px-8 lg:py-24">
            <h2 class="max-w-xl text-3xl font-semibold tracking-tight sm:text-4xl">Every trip has that one complicated bill.</h2>
            <p class="mt-4 max-w-[60ch] text-lg leading-relaxed text-slate-600">Split it however it really happened. Shares always add up to the last paisa.</p>
            <dl class="mt-12 grid grid-cols-1 gap-px overflow-hidden rounded-card border border-line bg-line sm:grid-cols-2 lg:grid-cols-4">
                @foreach([
                    ['Equally', 'The hotel, shared by everyone. Untick whoever slept elsewhere.'],
                    ['By amount', 'Dinner, where one person had the lobster.'],
                    ['By percentage', 'Groceries, when a couple covers half.'],
                    ['By car', 'Diesel and tolls, shared only by the people in that car.'],
                ] as [$term, $text])
                    <div class="bg-white p-6"><dt class="text-lg font-semibold text-slate-900">{{ $term }}</dt><dd class="mt-2 leading-relaxed text-slate-600">{{ $text }}</dd></div>
                @endforeach
            </dl>
        </div>
    </section>

    <section id="how" class="mx-auto max-w-6xl scroll-mt-8 px-5 py-20 sm:px-8 lg:py-24">
        <h2 class="text-3xl font-semibold tracking-tight sm:text-4xl">From first booking to last payment</h2>
        <ol class="mt-12 grid grid-cols-1 gap-x-10 gap-y-10 md:grid-cols-2 lg:grid-cols-4">
            @foreach([
                ['Create the trip', 'Name it, add dates, and plan the stops along the way.'],
                ['Bring the group', 'Share a link or invite by email. Add people who won’t sign up, too.'],
                ['Record as you go', 'Anyone can add an expense. You approve it before it counts.'],
                ['Settle up', 'Pay by UPI, cash or bank transfer and tick it off. Keep the PDF report.'],
            ] as [$step, $text])
                <li class="border-t-2 border-navy-800 pt-5"><span class="tnum text-sm font-medium text-slate-500">{{ $loop->iteration }}</span><h3 class="mt-1 text-lg font-semibold">{{ $step }}</h3><p class="mt-2 leading-relaxed text-slate-600">{{ $text }}</p></li>
            @endforeach
        </ol>
    </section>

    <section class="bg-navy-900">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-12 gap-y-6 px-5 py-16 sm:px-8">
            <div><h2 class="text-3xl font-semibold tracking-tight text-white">Where are you going next?</h2><p class="mt-2 text-lg text-white/70">Set up the trip now and add the first booking to it.</p></div>
            <a href="{{ route('register') }}" class="btn btn-lg bg-white text-navy-900 hover:bg-navy-50">Create a free account</a>
        </div>
    </section>
</main>

<footer class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-5 py-8 text-sm text-slate-500 sm:px-8">
    <p>© {{ date('Y') }} TripLedger</p>
    <p class="flex gap-5"><a href="{{ route('login') }}" class="hover:text-slate-900">Sign in</a><a href="{{ route('register') }}" class="hover:text-slate-900">Create account</a></p>
</footer>
</body>
</html>
