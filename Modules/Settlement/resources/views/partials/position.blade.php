{{--
    The user's standing: one net figure with the two sides it is made of.
    Expects $owedToYou and $youOwe.
--}}
@php
$net = round($owedToYou - $youOwe, 2);
$sum = max(0.01, $owedToYou + $youOwe);
@endphp
<section class="panel rise p-6 sm:p-8">
    <div class="contours drift absolute inset-0 opacity-[0.07]" aria-hidden="true"></div>
    <div class="relative flex flex-wrap items-end justify-between gap-x-12 gap-y-7">
        <div>
            <p>{{ $net > 0 ? 'Overall, you get back' : ($net < 0 ? 'Overall, you owe' : 'Your balance') }}</p>
            <p class="mt-1.5"><x-ui.money :value="abs($net)" count class="figure !text-white text-[46px] leading-none sm:text-[64px]" /></p>
        </div>
        @if($owedToYou + $youOwe > 0)
            <div class="w-full max-w-md">
                <div class="flex h-2.5 gap-1" aria-hidden="true">
                    @if($youOwe > 0)<span class="grow-x rounded-full bg-[#FF7A7F]" style="width:{{ $youOwe / $sum * 100 }}%"></span>@endif
                    @if($owedToYou > 0)<span class="grow-x flex-1 rounded-full bg-[#4FE3A1]" style="--i:4"></span>@endif
                </div>
                <dl class="mt-3 flex justify-between gap-6 text-[13px]">
                    <div><dt>You owe</dt><dd><x-ui.money :value="$youOwe" class="tnum text-base font-medium text-white" /></dd></div>
                    <div class="text-right"><dt>Owed to you</dt><dd><x-ui.money :value="$owedToYou" class="tnum text-base font-medium text-white" /></dd></div>
                </dl>
            </div>
        @else
            <p class="flex items-center gap-2"><x-ui.icon name="circle-check" class="text-[#4FE3A1]" />All settled up</p>
        @endif
    </div>
</section>
