{{--
    The ledger: what each person paid, what their share is, and the balance
    between the two after payments. Expects $ledger; $you highlights a member.
--}}
@php
$you ??= null;
$scale = max(1, $ledger->max(fn ($row) => abs($row->net)));
$hasPayments = $ledger->contains(fn ($row) => $row->sent > 0 || $row->received > 0);
@endphp
<div class="overflow-x-auto">
<table class="table">
    <thead>
        <tr>
            <th>Person</th>
            <th class="num hidden sm:table-cell">Paid</th>
            <th class="num hidden sm:table-cell">Share</th>
            @if($hasPayments)<th class="num hidden lg:table-cell">Settled</th>@endif
            <th class="hidden w-[28%] md:table-cell"><span class="flex justify-between"><span>Owes</span><span>Gets back</span></span></th>
            <th class="num">Balance</th>
            @auth<th class="w-10"><span class="sr-only">Statement</span></th>@endauth
        </tr>
    </thead>
    <tbody>
        @foreach($ledger as $row)
            @php $settled = $row->sent - $row->received; @endphp
            <tr style="--i:{{ $loop->index }}">
                <td>
                    <span class="flex items-center gap-3">
                        <x-ui.avatar :name="$row->member->display_name" :size="34" />
                        <span class="min-w-0">
                            @auth<a href="{{ route('people.show', $row->member->person_id) }}" class="block rounded font-medium text-slate-900 hover:text-accent-600">@else<span class="block font-medium text-slate-900">@endauth{{ $row->member->display_name }}@if($you && $you->id === $row->member->id) <span class="font-normal text-slate-400">(you)</span>@endif @auth</a>@else</span>@endauth
                            <span class="tnum block text-[13px] text-slate-500 sm:hidden">Paid @money($row->paid) · share @money($row->share)</span>
                            @unless($row->member->is_active)<span class="block text-[13px] text-slate-400">Inactive</span>@endunless
                        </span>
                    </span>
                </td>
                <td class="num hidden sm:table-cell"><x-ui.money :value="$row->paid" /></td>
                <td class="num hidden sm:table-cell"><x-ui.money :value="$row->share" /></td>
                @if($hasPayments)<td class="num hidden lg:table-cell">@if($settled != 0)<x-ui.money :value="$settled" signed />@else<span class="text-slate-300">–</span>@endif</td>@endif
                <td class="hidden md:table-cell">
                    <span class="balance-axis block" aria-hidden="true">
                        @if($row->net != 0)<span class="{{ $row->net > 0 ? 'balance-up' : 'balance-down' }}" style="width:{{ max(1, abs($row->net) / $scale * 50) }}%"></span>@endif
                    </span>
                </td>
                <td class="num">
                    @if($row->net == 0)
                        <span class="inline-flex items-center gap-1 text-slate-500"><x-ui.icon name="check" :size="14" />Settled</span>
                    @else
                        <x-ui.money :value="$row->net" signed tone class="font-medium" />
                        <span class="block text-[13px] text-slate-500 md:hidden">{{ $row->net > 0 ? 'gets back' : 'owes' }}</span>
                    @endif
                </td>
                @auth
                    <td class="no-print w-10 !pl-0 text-right">
                        <a href="{{ route('trips.export', ['trip' => $row->member->trip_id, 'person' => $row->member->id]) }}" class="btn btn-ghost btn-icon btn-sm" data-no-prefetch
                           aria-label="Download {{ $row->member->display_name }}’s statement" title="Download statement (PDF)"><x-ui.icon name="download" :size="16" /></a>
                    </td>
                @endauth
            </tr>
        @endforeach
    </tbody>
</table>
</div>
