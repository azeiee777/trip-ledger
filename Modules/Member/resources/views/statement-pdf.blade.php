@use('Modules\Core\Support\LocalTime')
@use('Modules\Core\Support\Money')
@use('Modules\Settlement\Models\Settlement')
{{--
    One person's statement, for one trip or for all of them. Expects $name, $title,
    $trips (PersonStatement::forMember results), $totals, $agrees, $generatedAt,
    and for all trips also $details and $due. Amounts arrive in paise.
--}}
@php
$rupees = fn (int $minor) => Money::fromMinor($minor);
$many = $trips->count() > 1;
$balance = fn (int $net) => $net > 0 ? 'Gets back '.Money::format($rupees($net)) : ($net < 0 ? 'Owes '.Money::format($rupees(-$net)) : 'Settled');
$tone = fn (int $net) => $net > 0 ? 'up' : ($net < 0 ? 'down' : 'muted');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>{{ $title }}</title>
@include('pdf.styles')
</head>
<body>
<div class="footer"><table><tr><td>{{ $title }} · TripLedger</td><td class="r">Page <span class="page"></span></td></tr></table></div>

<table class="head"><tr>
    <td><h1>{{ $name }}</h1><p class="muted">{{ $subtitle }}</p></td>
    <td class="r muted nowrap">Statement<br>{{ $generatedAt->format('j M Y, g:i A') }}</td>
</tr></table>

@if(! $agrees)
    <p class="note warn">Some lines below do not add up to the balance on the trip page. Please let the organiser know. The balance on the trip page is the one to go by.</p>
@endif

<table class="figures"><tr>
    <td><p class="muted">Paid for the group</p><p class="value">@money($rupees($totals['paid']))</p></td>
    <td><p class="muted">Share of expenses</p><p class="value">@money($rupees($totals['share']))</p></td>
    <td><p class="muted">Net payments</p><p class="value">@money($rupees($totals['sent'] - $totals['received']), true)</p></td>
    <td><p class="muted">Balance</p><p class="value {{ $tone($totals['net']) }}">{{ $balance($totals['net']) }}</p></td>
</tr></table>

@if(! empty($details))
    <h2>Details</h2>
    <table class="details"><tr>
        @foreach($details as $label => $value)
            <td><span class="muted">{{ $label }}</span><br><span class="strong">{{ $value }}</span></td>
            @if($loop->iteration % 3 === 0 && ! $loop->last)</tr><tr>@endif
        @endforeach
    </tr></table>
@endif

@if($many)
    <h2>Trip by trip</h2>
    <table class="grid">
        <thead><tr><th>Trip</th><th class="r">Paid</th><th class="r">Share</th><th class="r">Payments</th><th class="r">Balance</th></tr></thead>
        <tbody>
        @foreach($trips as $s)
            <tr>
                <td><span class="strong">{{ $s->trip->name }}</span>@if($s->trip->date_range)<br><span class="muted">{{ $s->trip->date_range }}</span>@endif</td>
                <td class="r nowrap">@money($rupees($s->totals['paid']))</td>
                <td class="r nowrap">@money($rupees($s->totals['share']))</td>
                <td class="r nowrap">@money($rupees($s->totals['sent'] - $s->totals['received']), true)</td>
                <td class="r nowrap {{ $tone($s->totals['net']) }}">{{ $balance($s->totals['net']) }}</td>
            </tr>
        @endforeach
            <tr class="total">
                <td>All trips</td>
                <td class="r nowrap">@money($rupees($totals['paid']))</td>
                <td class="r nowrap">@money($rupees($totals['share']))</td>
                <td class="r nowrap">@money($rupees($totals['sent'] - $totals['received']), true)</td>
                <td class="r nowrap">{{ $balance($totals['net']) }}</td>
            </tr>
        </tbody>
    </table>
@endif

@if(isset($due) && $due->isNotEmpty())
    <h2>Still open between you</h2>
    <table class="grid">
        <thead><tr><th>Trip</th><th>From</th><th>To</th><th class="r">Due</th></tr></thead>
        <tbody>
        @foreach($due as $s)
            <tr><td>{{ $s->trip->name }}</td><td class="strong">{{ $s->payer->display_name }}</td><td class="strong">{{ $s->receiver->display_name }}</td><td class="r nowrap">@money($s->remaining_amount)</td></tr>
        @endforeach
        </tbody>
    </table>
@endif

@foreach($trips as $s)
    @php $t = $s->totals; @endphp
    <div @class(['trip' => $many])>
        <h2 @class(['first' => $many])>{{ $many ? $s->trip->name : 'How the balance is worked out' }}@if($many && $s->trip->date_range) <span class="muted">· {{ $s->trip->date_range }}</span>@endif</h2>

        @unless($s->agrees)<p class="note warn">These lines do not add up to the balance on the trip page.</p>@endunless

        <table class="sum" style="width:auto">
            <tr><td>Paid for the group</td><td class="r nowrap">@money($rupees($t['paid']))</td></tr>
            <tr><td>− Share of expenses</td><td class="r nowrap">@money($rupees($t['share']))</td></tr>
            <tr><td>+ Payments made</td><td class="r nowrap">@money($rupees($t['sent']))</td></tr>
            <tr><td>− Payments received</td><td class="r nowrap">@money($rupees($t['received']))</td></tr>
            <tr class="eq"><td>= Balance</td><td class="r nowrap {{ $tone($t['net']) }}">{{ $balance($t['net']) }}</td></tr>
        </table>

        <h2>Expenses ({{ $s->expenses->count() }})</h2>
        @if($s->expenses->isEmpty())
            <p class="muted">{{ $s->member->display_name }} has not paid for or shared any expense on this trip.</p>
        @else
            <table class="grid">
                <thead><tr><th style="width:11%">Date</th><th style="width:31%">Expense</th><th style="width:18%">Paid by</th><th class="r" style="width:14%">Amount</th><th class="r" style="width:13%">Share</th><th class="r" style="width:13%">Paid</th></tr></thead>
                <tbody>
                @foreach($s->expenses as $line)
                    @php $e = $line->expense; @endphp
                    <tr>
                        <td class="nowrap">{{ $e->expense_date->format('j M y') }}</td>
                        <td><span class="strong">{{ $e->title }}</span><br><span class="muted">{{ collect([$e->category?->name, $e->carGroup?->name ?? (in_array($e->split_type, ['custom', 'percentage'], true) ? 'Split by '.Str::lower($e->split_label) : null)])->filter()->implode(' · ') ?: 'Uncategorised' }}</span></td>
                        <td>{{ $e->paidByMember?->display_name }}</td>
                        <td class="r nowrap">@money($e->amount)</td>
                        <td class="r nowrap">@if($line->share)@money($rupees($line->share))@else<span class="muted">–</span>@endif</td>
                        <td class="r nowrap">@if($line->paid)@money($rupees($line->paid))@else<span class="muted">–</span>@endif</td>
                    </tr>
                @endforeach
                    <tr class="total"><td colspan="4">Total</td><td class="r nowrap">@money($rupees($t['share']))</td><td class="r nowrap">@money($rupees($t['paid']))</td></tr>
                </tbody>
            </table>
        @endif

        @if($s->payments->isNotEmpty())
            <h2>Payments</h2>
            <table class="grid">
                <thead><tr><th style="width:14%">Date</th><th>From</th><th>To</th><th>Note</th><th class="r" style="width:15%">Made</th><th class="r" style="width:15%">Received</th></tr></thead>
                <tbody>
                @foreach($s->payments as $line)
                    @php $p = $line->settlement; @endphp
                    <tr>
                        <td class="nowrap">{{ LocalTime::at($p->settled_at ?? $p->updated_at)?->format('j M y') }}</td>
                        <td class="strong">{{ $p->payer->display_name }}</td>
                        <td class="strong">{{ $p->receiver->display_name }}</td>
                        <td class="muted">{{ collect([Settlement::METHODS[$p->payment_method ?? ''] ?? null, $p->payment_note])->filter()->implode(', ') }}</td>
                        <td class="r nowrap">@if($line->sent)@money($rupees($line->sent))@else<span class="muted">–</span>@endif</td>
                        <td class="r nowrap">@if($line->received)@money($rupees($line->received))@else<span class="muted">–</span>@endif</td>
                    </tr>
                @endforeach
                    <tr class="total"><td colspan="4">Total</td><td class="r nowrap">@money($rupees($t['sent']))</td><td class="r nowrap">@money($rupees($t['received']))</td></tr>
                </tbody>
            </table>
        @endif

        @if($s->open->isNotEmpty())
            <h2>Still to settle</h2>
            <table class="grid">
                <thead><tr><th>From</th><th>To</th><th class="r">Due</th></tr></thead>
                <tbody>
                @foreach($s->open as $p)
                    <tr><td class="strong">{{ $p->payer->display_name }}</td><td class="strong">{{ $p->receiver->display_name }}</td><td class="r nowrap">@money($p->remaining_amount)</td></tr>
                @endforeach
                </tbody>
            </table>
        @elseif($t['net'] !== 0)
            <p class="note">No payment plan has been made for this trip yet.</p>
        @endif

        @if($s->personal->isNotEmpty())
            <h2>Personal expenses</h2>
            <p class="muted" style="margin-bottom:6px">Kept for their own records. They are not shared and not part of the balance.</p>
            <table class="grid">
                <thead><tr><th style="width:14%">Date</th><th>Expense</th><th class="r" style="width:18%">Amount</th></tr></thead>
                <tbody>
                @foreach($s->personal as $e)
                    <tr><td class="nowrap">{{ $e->expense_date->format('j M y') }}</td><td>{{ $e->title }}</td><td class="r nowrap">@money($e->amount)</td></tr>
                @endforeach
                    <tr class="total"><td colspan="2">Total</td><td class="r nowrap">@money($rupees($s->personal->sum(fn ($e) => Money::toMinor($e->amount))))</td></tr>
                </tbody>
            </table>
        @endif

        @if($s->waiting)
            <p class="note">{{ $s->waiting }} {{ Str::plural('expense', $s->waiting) }} waiting for the organiser’s approval {{ $s->waiting === 1 ? 'is' : 'are' }} not included yet.</p>
        @endif
    </div>
@endforeach
</body>
</html>
