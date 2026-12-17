{{-- The sum of everything open between the user and other people --}}
@php
$net = round($owedToYou - $youOwe, 2);
@endphp
<section class="panel rise px-6 py-7 sm:px-8 sm:py-9">
    <div class="contours drift absolute inset-0 opacity-[0.07]" aria-hidden="true"></div>
    <div class="relative flex flex-wrap items-end justify-between gap-x-10 gap-y-6">
        <div>
            <h1 class="!font-sans !text-sm !font-normal !tracking-normal !text-navy-200">{{ $net > 0 ? 'People owe you' : ($net < 0 ? 'You owe people' : 'Between you and everyone') }}</h1>
            <p class="mt-1.5"><x-ui.money :value="abs($net)" count class="figure !text-white text-[44px] leading-none sm:text-[60px]" /></p>
        </div>
        @if($owedToYou && $youOwe)
            <dl class="flex gap-8">
                <div><dt class="text-[13px]">To collect</dt><dd><x-ui.money :value="$owedToYou" class="figure !text-[#4FE3A1] text-xl" /></dd></div>
                <div><dt class="text-[13px]">To pay</dt><dd><x-ui.money :value="$youOwe" class="figure !text-[#FF9A9D] text-xl" /></dd></div>
            </dl>
        @elseif($net == 0)
            <p class="max-w-[34ch]">{{ $counts[''] ? 'No payments are waiting. Amounts appear here once a trip has a payment plan.' : 'Add the people you travel with to keep track of every one of them.' }}</p>
        @endif
    </div>
</section>
