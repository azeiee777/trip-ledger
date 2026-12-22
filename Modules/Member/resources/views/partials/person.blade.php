@use('Modules\Core\Support\Money')
@use('Modules\Settlement\Models\Settlement')
@php
$first = Str::before($person->name, ' ');
$between = $account->between;
$dueNet = Money::toMinor($between);
@endphp

<section class="panel rise mb-5 p-6 sm:p-8">
    <div class="contours drift absolute inset-0 opacity-[0.07]" aria-hidden="true"></div>
    <div class="relative flex flex-wrap items-start gap-x-6 gap-y-5">
        <x-ui.avatar :name="$person->name" :size="84" class="ring-4 ring-white/10" :style="'view-transition-name:person-'.$person->id" />
        <div class="min-w-0 flex-1 basis-56">
            <h1 class="text-[30px] leading-9 !text-white [overflow-wrap:anywhere] sm:text-[36px] sm:leading-[42px]">{{ $person->name }}</h1>
            <p class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1">
                @if($isMe)
                    <span>This is you</span>
                @elseif($person->hasAccount())
                    <span class="inline-flex items-center gap-1.5"><x-ui.icon name="circle-check" :size="15" class="text-[#4FE3A1]" />On TripLedger</span>
                @else
                    <span>No account yet</span>
                @endif
                @if($canSeeDetails && $person->city)<span class="inline-flex items-center gap-1.5"><x-ui.icon name="map-pin" :size="14" />{{ $person->city }}</span>@endif
            </p>
            <div class="no-print mt-5 flex flex-wrap gap-2">
                @if($canSeeDetails && ! $isMe && $person->whatsapp_number)
                    <a href="https://wa.me/{{ $person->whatsapp_number }}" target="_blank" rel="noopener" class="btn btn-glass btn-sm"><x-ui.icon name="send" :size="15" />WhatsApp</a>
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $person->phone) }}" class="btn btn-glass btn-sm"><x-ui.icon name="smartphone" :size="15" />Call</a>
                @endif
                @if($canSeeDetails && ! $isMe && $person->email)<a href="mailto:{{ $person->email }}" class="btn btn-glass btn-sm"><x-ui.icon name="mail" :size="15" />Email</a>@endif
                @if($canEdit)<button type="button" class="btn btn-glass btn-sm" data-dialog-open="edit-person"><x-ui.icon name="pencil" :size="15" />Edit</button>@endif
                @if($isMe)<a href="{{ route('profile.edit') }}" class="btn btn-glass btn-sm"><x-ui.icon name="pencil" :size="15" />Edit in account settings</a>@endif
                <button type="button" class="btn btn-glass btn-sm" data-dialog-open="export-person"><x-ui.icon name="download" :size="15" />Export</button>
                @if($mergeTargets->isNotEmpty() || $canDelete)
                    <button type="button" class="btn btn-glass btn-sm" data-dialog-open="more-person"><x-ui.icon name="ellipsis" :size="17" />More</button>
                @endif
            </div>
        </div>

        @unless($isMe)
            <div class="w-full rounded-[18px] bg-white/[0.08] p-5 sm:w-auto sm:min-w-[250px]">
                <p>{{ $between > 0 ? "{$first} owes you" : ($between < 0 ? "You owe {$first}" : "Between you and {$first}") }}</p>
                <p class="mt-1"><x-ui.money :value="abs($between)" count class="figure !text-white text-[34px] leading-none" /></p>
                @if($account->due->isNotEmpty())
                    <button type="button" class="btn btn-on-navy mt-4 w-full" data-dialog-open="settle-person">Settle up</button>
                @elseif($unplanned->isNotEmpty())
                    <p class="mt-3 max-w-[28ch] text-[13px]"><a href="{{ route('trips.show', ['trip' => $unplanned->first(), 'tab' => 'settlement']) }}" class="rounded font-medium text-white underline decoration-white/40 underline-offset-[3px] hover:decoration-white">{{ $unplanned->first()->name }}</a>{{ $unplanned->count() > 1 ? ' and '.($unplanned->count() - 1).' more have' : ' has' }} no payment plan yet, so this can still change.</p>
                @else
                    <p class="mt-3 flex items-center gap-1.5 text-[13px]"><x-ui.icon name="circle-check" :size="15" class="text-[#4FE3A1]" />Nothing to settle between you</p>
                @endif
            </div>
        @endunless
    </div>
</section>

<x-ui.dialog id="export-person" title="Export {{ $isMe ? 'your trips' : $first }}"
             description="{{ $account->trips->count() }} {{ Str::plural('trip', $account->trips->count()) }}: every expense, share and payment, and how each balance adds up.">
    <div class="grid grid-cols-1 gap-2 px-6 pb-6 pt-4 sm:grid-cols-2">
        <a href="{{ route('people.export', $person) }}" class="choice h-auto flex-col items-start gap-1 p-4" data-no-prefetch data-dialog-close>
            <x-ui.icon name="file-text" :size="20" class="text-accent-600" /><span class="text-slate-900">PDF</span><span class="text-[13px] font-normal text-slate-500">To read, print or share{{ $canSeeDetails ? ', with contact details' : '' }}</span>
        </a>
        <a href="{{ route('people.export', [$person, 'format' => 'csv']) }}" class="choice h-auto flex-col items-start gap-1 p-4" data-no-prefetch data-dialog-close>
            <x-ui.icon name="file-spreadsheet" :size="20" class="text-success-600" /><span class="text-slate-900">Spreadsheet</span><span class="text-[13px] font-normal text-slate-500">One row per expense and payment, for Excel or Sheets</span>
        </a>
    </div>
</x-ui.dialog>

<dl class="mb-5 grid grid-cols-2 gap-3 xl:grid-cols-4">
    <div class="card rise p-5" style="--i:1">
        <dt class="text-[13px] text-slate-500">Paid for the group</dt>
        <dd class="mt-1"><x-ui.money :value="$account->paid" count class="figure text-[22px] leading-7" /></dd>
    </div>
    <div class="card rise p-5" style="--i:2">
        <dt class="text-[13px] text-slate-500">{{ $isMe ? 'Your share' : 'Their share' }}</dt>
        <dd class="mt-1"><x-ui.money :value="$account->share" count class="figure text-[22px] leading-7" /></dd>
    </div>
    <div class="card rise p-5" style="--i:3">
        <dt class="text-[13px] text-slate-500">{{ $account->net > 0 ? 'Gets back in total' : ($account->net < 0 ? 'Owes in total' : 'Balance') }}</dt>
        <dd class="mt-1"><x-ui.money :value="abs($account->net)" count :class="'figure text-[22px] leading-7'.($account->net > 0 ? ' !text-success-600' : ($account->net < 0 ? ' !text-danger-600' : ''))" /></dd>
    </div>
    <div class="card rise p-5" style="--i:4">
        <dt class="text-[13px] text-slate-500">{{ $isMe ? 'Trips' : 'Trips together' }}</dt>
        <dd class="figure mt-1 text-[22px] leading-7">{{ $account->trips->count() }}</dd>
    </div>
</dl>

@if($account->due->isNotEmpty())
    <section class="card rise mb-5" style="--i:3">
        <div class="card-head"><h2 class="card-title">Between the two of you</h2></div>
        <ul class="divide-y divide-line-soft">@foreach($account->due as $settlement)@include('settlement::partials.item', ['showTrip' => true])@endforeach</ul>
    </section>
@endif

<section class="card rise mb-5" style="--i:4">
    <div class="card-head"><h2 class="card-title">Trip by trip</h2></div>
    @if($account->trips->isEmpty())
        <p class="px-6 pb-10 pt-4 text-center text-slate-500">Not on a trip yet. Add {{ $first }} from a trip’s Members tab, or while creating one.</p>
    @else
        <ul class="px-2 pb-3 sm:px-3">
            @foreach($account->trips as $row)
                <li class="flex items-center gap-1">
                    <a href="{{ route('trips.show', ['trip' => $row->trip, 'tab' => 'settlement']) }}" class="group flex min-w-0 flex-1 items-center gap-3 rounded-[16px] p-2.5 transition-colors hover:bg-slate-50 sm:gap-4 sm:p-3">
                        <x-trip.cover :trip="$row->trip" class="h-[44px] w-[52px] shrink-0 rounded-[12px] sm:h-[52px] sm:w-[76px]" />
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-medium text-slate-900">{{ $row->trip->name }}</span>
                            <span class="tnum block text-[13px] text-slate-500">Paid @money($row->paid)<span class="hidden sm:inline">, share @money($row->share)</span></span>
                        </span>
                        <span class="shrink-0 text-right">
                            @if($row->net == 0)
                                <span class="inline-flex items-center gap-1 text-[13px] text-slate-500"><x-ui.icon name="check" :size="14" />Settled</span>
                            @else
                                <x-ui.money :value="$row->net" signed tone class="tnum block font-medium" />
                                <span class="block text-xs text-slate-500">{{ $row->net > 0 ? 'gets back' : 'owes' }}</span>
                            @endif
                        </span>
                    </a>
                    <a href="{{ route('trips.export', ['trip' => $row->trip, 'person' => $row->member->id]) }}" class="btn btn-ghost btn-icon btn-sm shrink-0" data-no-prefetch
                       aria-label="Download the statement for {{ $row->trip->name }}" title="Download this trip’s statement (PDF)"><x-ui.icon name="download" :size="16" /></a>
                </li>
            @endforeach
        </ul>
    @endif
</section>

<div @class(['grid grid-cols-1 items-start gap-5', 'xl:grid-cols-[minmax(0,1fr)_290px]' => $canSeeDetails])>
    <section class="card rise" style="--i:5">
        <div class="card-head"><h2 class="card-title">Latest expenses</h2></div>
        @if($expenses->isEmpty())
            <p class="px-6 pb-10 pt-4 text-center text-slate-500">Nothing shared yet.</p>
        @else
            <ul class="px-2 pb-3 sm:px-3">
                @foreach($expenses as $expense)
                    @php
                        $paidIt = $memberIds->contains($expense->paid_by_member_id);
                        $part = $expense->splits->where('is_excluded', false)->sum('share_amount');
                    @endphp
                    <li>
                        <a href="{{ route('trips.show', ['trip' => $expense->trip_id, 'tab' => 'expenses', 'q' => $expense->title]) }}" class="flex items-center gap-3 rounded-[14px] px-3 py-2.5 transition-colors hover:bg-slate-50">
                            <span class="tile h-10 w-10"><x-ui.icon :name="$expense->category?->icon_name ?? 'tag'" :size="18" /></span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate font-medium text-slate-900">{{ $expense->title }}</span>
                                <span class="block truncate text-[13px] text-slate-500">{{ $expense->trip->name }} · {{ $expense->expense_date->format('j M Y') }}</span>
                            </span>
                            <span class="shrink-0 text-right">
                                <x-ui.money :value="$part" class="tnum block font-medium text-slate-900" />
                                <span class="tnum block text-xs text-slate-500">{{ $paidIt ? 'share, paid' : 'share of' }} @money($expense->amount)</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    @if($canSeeDetails)
        <section class="card rise p-6" style="--i:6">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="card-title">Details</h2>
                @if($canEdit)<button type="button" class="link text-[13px]" data-dialog-open="edit-person">Edit</button>@endif
            </div>
            <dl class="space-y-3.5">
                @foreach([
                    ['smartphone', 'Phone', $person->phone], ['mail', 'Email', $person->email], ['banknote', 'UPI ID', $person->upi_id],
                    ['map-pin', 'City', $person->city], ['utensils', 'Food', $person->food_label], ['heart-pulse', 'Emergency contact', $person->emergency_contact],
                ] as [$icon, $label, $value])
                    <div class="flex gap-3">
                        <x-ui.icon :name="$icon" :size="17" class="mt-0.5 text-slate-400" />
                        <div class="min-w-0">
                            <dt class="text-[13px] leading-4 text-slate-500">{{ $label }}</dt>
                            <dd class="[overflow-wrap:anywhere]">
                                @if($value)
                                    <span class="text-slate-900">{{ $value }}</span>
                                @elseif($canEdit)
                                    <button type="button" class="link" data-dialog-open="edit-person">Add</button>
                                @else
                                    <span class="text-slate-400">Not set</span>
                                @endif
                            </dd>
                        </div>
                    </div>
                @endforeach
            </dl>
            @if($person->hasAccount() && ! $isMe)<p class="mt-5 text-[13px] text-slate-500">{{ $first }} has an account and looks after these details.</p>@endif
        </section>
    @endif
</div>

@include('member::partials.dialogs')
