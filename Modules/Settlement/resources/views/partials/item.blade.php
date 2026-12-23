@use('Modules\Settlement\Models\Settlement')
@use('Modules\Core\Support\LocalTime')
{{-- One payer → receiver row. Expects $settlement; $showTrip adds the trip name. --}}
@php
$s = $settlement;
$showTrip ??= false;
$readonly ??= false;
$user = auth()->user();
$isPaid = $s->status === 'paid';
$mine = fn ($member) => $user && $member->user_id === $user->id ? 'You' : $member->display_name;
$bag = "settlement{$s->id}";
@endphp
<li class="flex flex-wrap items-center gap-x-6 gap-y-3 px-5 py-4 sm:px-6">
    <div class="flex min-w-0 flex-1 basis-72 items-center gap-3">
        <span class="flex shrink-0 items-center"><x-ui.avatar :name="$s->payer->display_name" :size="34" class="ring-2 ring-white" /><x-ui.avatar :name="$s->receiver->display_name" :size="34" class="-ml-2 ring-2 ring-white" /></span>
        <div class="min-w-0">
            <p class="text-slate-500 [overflow-wrap:anywhere]"><span class="font-medium text-slate-900">{{ $mine($s->payer) }}</span> {{ $isPaid ? 'paid' : ($mine($s->payer) === 'You' ? 'pay' : 'pays') }} <span class="font-medium text-slate-900">{{ $mine($s->receiver) === 'You' ? 'you' : $s->receiver->display_name }}</span></p>
            <p class="mt-0.5 text-[13px] text-slate-500">
                @if($showTrip)<a href="{{ route('trips.show', ['trip' => $s->trip_id, 'tab' => 'settlement']) }}" class="hover:text-slate-900 hover:underline">{{ $s->trip->name }}</a>@endif
                @if($isPaid){{ $showTrip ? '·' : '' }} {{ collect([Settlement::METHODS[$s->payment_method ?? ''] ?? null, LocalTime::at($s->settled_at)?->format('j M Y'), $s->payment_note])->filter()->implode(' · ') }}
                @elseif($s->status === 'partial'){{ $showTrip ? '·' : '' }} @money($s->paid_amount) of @money($s->amount) paid @endif
            </p>
            @if($s->status === 'partial')
                <span class="mt-1.5 block h-1.5 w-44 max-w-full rounded-full bg-accent-100" aria-hidden="true"><span class="block h-full rounded-full bg-accent-600" style="width:{{ min(100, $s->paid_amount / max(0.01, (float) $s->amount) * 100) }}%"></span></span>
            @endif
        </div>
    </div>

    <div class="flex w-full min-w-0 items-center justify-between gap-3 sm:w-auto sm:gap-6">
    <x-ui.money :value="$isPaid ? $s->paid_amount : $s->remaining_amount" @class(['tnum text-base font-semibold', 'text-slate-900' => ! $isPaid, 'text-slate-500' => $isPaid]) />

    @unless($readonly)
    <div class="no-print flex min-w-0 flex-wrap items-center justify-end gap-2 sm:min-w-[200px]">
        @if($isPaid)
            <x-ui.badge tone="success"><x-ui.icon name="check" :size="12" />Settled</x-ui.badge>
        @else
            @if($s->upi_link && $s->payer->user_id === $user?->id)
                <a href="{{ $s->upi_link }}" class="btn btn-secondary btn-sm" title="Opens a UPI app on your phone"><x-ui.icon name="smartphone" :size="15" />Pay with UPI</a>
            @endif
            @can('remind', $s)
                <a href="{{ \App\Support\WhatsApp::link(\Modules\Settlement\Support\ShareText::reminder($s), $s->payerPhoneFor($user)) }}" target="_blank" rel="noopener" class="btn btn-ghost btn-sm" title="Send {{ $s->payer->display_name }} a reminder on WhatsApp" aria-label="Remind {{ $s->payer->display_name }} on WhatsApp"><x-ui.icon name="send" :size="15" /><span class="max-sm:sr-only">WhatsApp</span></a>
                @if($s->payerEmail())
                <form method="POST" action="{{ route('settlements.remind', $s) }}">@csrf
                    <button type="submit" class="btn btn-ghost btn-sm" title="{{ $s->reminded_at ? 'Last emailed '.$s->reminded_at->diffForHumans() : 'Email '.$s->payer->display_name.' what they owe' }}" aria-label="Email {{ $s->payer->display_name }} a reminder"><x-ui.icon name="mail" :size="15" /><span class="max-sm:sr-only">Email</span></button>
                </form>
                @endif
            @endcan
            @can('pay', $s)
                <button type="button" class="btn btn-primary btn-sm" data-dialog-open="pay-{{ $s->id }}">Record payment</button>
            @else
                <x-ui.badge :tone="Settlement::STATUSES[$s->status]['tone']">{{ Settlement::STATUSES[$s->status]['label'] }}</x-ui.badge>
            @endcan
        @endif
        @if((float) $s->paid_amount > 0 && $user?->can('reopen', $s))
            <x-ui.menu width="w-52">
                <x-slot:trigger><button type="button" class="btn btn-ghost btn-icon btn-sm" aria-haspopup="true" :aria-expanded="open" aria-label="More actions"><x-ui.icon name="ellipsis" :size="17" /></button></x-slot:trigger>
                <form method="POST" action="{{ route('settlements.reopen', $s) }}" data-confirm="Reverse this payment?" data-confirm-body="{{ \Modules\Core\Support\Money::format($s->paid_amount) }} from {{ $s->payer->display_name }} to {{ $s->receiver->display_name }} is due again. Use this to fix a payment recorded by mistake." data-confirm-action="Reverse payment">
                    @csrf @method('PATCH')
                    <button type="submit" class="menu-item"><x-ui.icon name="undo-2" :size="16" />Reverse payment</button>
                </form>
            </x-ui.menu>
        @endif
    </div>
    @endunless
    </div>

@if(! $readonly && ! $isPaid && $user?->can('pay', $s))
    <x-ui.dialog id="pay-{{ $s->id }}" title="Record payment" :description="$s->payer->display_name.' to '.$s->receiver->display_name" :open="$errors->getBag($bag)->any()">
        <form method="POST" action="{{ route('settlements.mark-paid', $s) }}">
            @csrf @method('PATCH')
            <div class="space-y-5 px-6 py-5">
                <x-ui.input name="paid_amount" id="paid-{{ $s->id }}" type="number" inputmode="decimal" step="0.01" min="0.01" :max="number_format($s->remaining_amount, 2, '.', '')" label="Amount" prefix="₹" :bag="$bag"
                            class="no-spin tnum !h-12 !text-xl font-semibold" :value="number_format($s->remaining_amount, 2, '.', '')" :hint="'Enter less for a part payment. '.\Modules\Core\Support\Money::format($s->remaining_amount).' is due.'" required data-autofocus />
                <x-ui.select name="payment_method" id="method-{{ $s->id }}" label="Paid by" :bag="$bag" :options="Settlement::METHODS" required />
                <x-ui.input name="payment_note" id="note-{{ $s->id }}" label="Note" :bag="$bag" maxlength="255" placeholder="Reference number or app used" optional />
            </div>
            <div class="flex justify-end gap-2 px-6 pb-6">
                <button type="button" class="btn btn-secondary" data-dialog-close>Cancel</button>
                <button type="submit" class="btn btn-primary">Record payment</button>
            </div>
        </form>
    </x-ui.dialog>
@endif
</li>
