@use('App\Support\TripScene')
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    @include('layouts.partials.head', ['title' => 'TripLedger'])
    <meta name="description" content="Track shared expenses on group trips, split them fairly, and settle up with a short list of payments.">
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
    <p class="flex gap-5"><a href="{{ route('login') }}" class="hover:text-slate-900">Sign in</a><a href="{{ route('register') }}" class="hover:text-slate-900">Create account</a></p>
</footer>
</body>
</html>
