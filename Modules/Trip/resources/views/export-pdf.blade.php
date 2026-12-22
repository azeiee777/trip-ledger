@use('Modules\Core\Support\LocalTime')
@use('Modules\Settlement\Models\Settlement')
@use('Modules\Trip\Models\Trip')
{{-- Rendered by dompdf: tables and simple CSS only, and DejaVu Sans because it contains the ₹ sign --}}
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>{{ $trip->name }} – expense report</title>
@include('pdf.styles')
</head>
<body>
<div class="footer"><table><tr><td>{{ $trip->name }} · TripLedger</td><td class="r">Page <span class="page"></span></td></tr></table></div>

@php
$total = $expenses->sum('amount');
$active = $ledger->where('member.is_active', true);
$outstanding = $ledger->sum(fn ($row) => max(0, $row->net));
$hasPayments = $settlements->contains(fn ($s) => (float) $s->paid_amount > 0);
@endphp

<table class="head"><tr>
    <td><h1>{{ $trip->name }}</h1><p class="muted">{{ collect([$trip->destination, $trip->date_range, Trip::STATUSES[$trip->status]['label'] ?? null])->filter()->implode('  ·  ') }}</p></td>
    <td class="r muted nowrap">Expense report<br>{{ $generatedAt->format('j M Y, g:i A') }}</td>
</tr></table>

<table class="figures"><tr>
    <td><p class="muted">Group spend</p><p class="value">@money($total)</p></td>
    <td><p class="muted">Expenses</p><p class="value">{{ $expenses->count() }}</p></td>
    <td><p class="muted">Average per person</p><p class="value">@money($active->count() ? $total / $active->count() : 0)</p></td>
    <td><p class="muted">Still to settle</p><p class="value">@money($outstanding)</p></td>
</tr></table>

<h2>Balances</h2>
<table class="grid">
    <thead><tr><th>Person</th><th class="r">Paid</th><th class="r">Share</th>@if($hasPayments)<th class="r">Settled</th>@endif<th class="r">Balance</th></tr></thead>
    <tbody>
    @foreach($ledger as $row)
        <tr>
            <td class="strong">{{ $row->member->display_name }}</td>
            <td class="r nowrap">@money($row->paid)</td>
            <td class="r nowrap">@money($row->share)</td>
            @if($hasPayments)<td class="r nowrap">@money($row->sent - $row->received, true)</td>@endif
            <td class="r nowrap {{ $row->net > 0 ? 'up' : ($row->net < 0 ? 'down' : 'muted') }}">@if($row->net > 0) gets back @money($row->net) @elseif($row->net < 0) owes @money(abs($row->net)) @else settled @endif</td>
        </tr>
    @endforeach
    </tbody>
</table>

<h2>Settlements</h2>
@if($settlements->isEmpty())
    <p class="muted">{{ $outstanding > 0 ? 'No payment plan has been created yet.' : 'Nothing to settle.' }}</p>
@else
    <table class="grid">
        <thead><tr><th>From</th><th>To</th><th class="r">Amount</th><th class="r">Paid</th><th class="r">Due</th><th>Status</th></tr></thead>
        <tbody>
        @foreach($settlements as $s)
            <tr>
                <td class="strong">{{ $s->payer->display_name }}</td>
                <td class="strong">{{ $s->receiver->display_name }}</td>
                <td class="r nowrap">@money($s->amount)</td>
                <td class="r nowrap">@money($s->paid_amount)</td>
                <td class="r nowrap">@money($s->remaining_amount)</td>
                <td>{{ collect([Settlement::STATUSES[$s->status]['label'], Settlement::METHODS[$s->payment_method ?? ''] ?? null, LocalTime::at($s->settled_at)?->format('j M Y')])->filter()->implode(', ') }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif

@if($expenses->isNotEmpty())
    <h2>Spend by category</h2>
    <table class="grid">
        <thead><tr><th>Category</th><th class="r">Expenses</th><th class="r">Amount</th><th class="r">Part of total</th></tr></thead>
        <tbody>
        @foreach($expenses->groupBy(fn ($e) => $e->category?->name ?? 'Uncategorised')->sortByDesc(fn ($group) => $group->sum('amount')) as $name => $group)
            <tr><td class="strong">{{ $name }}</td><td class="r">{{ $group->count() }}</td><td class="r nowrap">@money($group->sum('amount'))</td><td class="r">{{ number_format($group->sum('amount') / $total * 100, 1) }}%</td></tr>
        @endforeach
        </tbody>
    </table>

    <h2>All expenses</h2>
    <table class="grid">
        <thead><tr><th style="width:11%">Date</th><th style="width:27%">Expense</th><th style="width:16%">Paid by</th><th style="width:30%">Split between</th><th class="r" style="width:16%">Amount</th></tr></thead>
        <tbody>
        @foreach($expenses as $expense)
            @php
                $splits = $expense->splits->where('is_excluded', false);
                $sharers = $splits->map(fn ($s) => $s->member?->display_name ?? 'Former member');
                $even = $splits->map(fn ($s) => (float) $s->share_amount);
            @endphp
            <tr>
                <td class="nowrap">{{ $expense->expense_date->format('j M y') }}</td>
                <td><span class="strong">{{ $expense->title }}</span><br><span class="muted">{{ $expense->category?->name ?? 'Uncategorised' }}</span></td>
                <td>{{ $expense->paidByMember?->display_name }}</td>
                <td>
                    @if($expense->carGroup){{ $expense->carGroup->name }}: {{ $sharers->implode(', ') }}
                    @elseif(in_array($expense->split_type, ['custom', 'percentage'], true)){{ $splits->map(fn ($s) => ($s->member?->display_name ?? 'Former member').' '.\Modules\Core\Support\Money::format($s->share_amount))->implode(', ') }}
                    @elseif($splits->count() > 1 && $splits->count() === $active->count())Everyone
                    @else{{ $sharers->implode(', ') }}@endif
                    @if($even->isNotEmpty() && ! in_array($expense->split_type, ['custom', 'percentage'], true))<br><span class="muted">@money($even->min()) each{{ $even->max() - $even->min() > 0.001 ? ', rounded' : '' }}</span>@endif
                </td>
                <td class="r nowrap strong">@money($expense->amount)</td>
            </tr>
        @endforeach
            <tr class="total"><td colspan="4">Total</td><td class="r nowrap">@money($total)</td></tr>
        </tbody>
    </table>
@endif
</body>
</html>
