{{--
    The user's standing: one net figure with the two sides it is made of.
    Expects $owedToYou and $youOwe.
--}}
@php
$net = round($owedToYou - $youOwe, 2);
$sum = max(0.01, $owedToYou + $youOwe);
@endphp
<div class="flex h-full flex-col p-5 sm:p-6">
    <p class="text-slate-500">{{ $net > 0 ? 'Overall, you get back' : ($net < 0 ? 'Overall, you owe' : 'Your balance') }}</p>
    <p class="mt-1"><x-ui.money :value="abs($net)" class="text-4xl font-semibold tracking-tight text-slate-900 sm:text-5xl" /></p>
    @if($owedToYou + $youOwe > 0)
        <div class="mt-auto pt-6">
            <div class="flex h-2 gap-0.5" aria-hidden="true">
                @if($youOwe > 0)<span class="rounded-full bg-danger-500" style="width:{{ $youOwe / $sum * 100 }}%"></span>@endif
                @if($owedToYou > 0)<span class="flex-1 rounded-full bg-success-500"></span>@endif
            </div>
            <dl class="mt-3 flex flex-wrap justify-between gap-x-8 gap-y-2">
                <div><dt class="flex items-center gap-1.5 text-[13px] text-slate-500"><span class="h-2 w-2 rounded-full bg-danger-500" aria-hidden="true"></span>You owe</dt><dd><x-ui.money :value="$youOwe" class="tnum font-medium text-slate-900" /></dd></div>
                <div class="sm:text-right"><dt class="flex items-center gap-1.5 text-[13px] text-slate-500 sm:justify-end"><span class="h-2 w-2 rounded-full bg-success-500" aria-hidden="true"></span>Owed to you</dt><dd><x-ui.money :value="$owedToYou" class="tnum font-medium text-slate-900" /></dd></div>
            </dl>
        </div>
    @else
        <p class="mt-2 flex items-center gap-1.5 text-slate-500"><x-ui.icon name="circle-check" :size="16" class="text-success-500" />All settled up</p>
    @endif
</div>
