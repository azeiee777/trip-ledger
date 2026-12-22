@extends('core::mail.partials.layout')
@section('title', 'A friendly reminder to settle up')
@section('content')
@php $s = $settlement; @endphp
<p style="margin:0;font-size:15px;line-height:1.6;">{{ $senderName }} sent you a reminder about {{ $s->trip->name }}.</p>
<p style="margin:18px 0 0;font-size:15px;line-height:1.6;">You still owe <strong>{{ $s->receiver->display_name }}</strong></p>
<p style="margin:4px 0 22px;font-size:30px;font-weight:700;color:#0B1230;">{{ \Modules\Core\Support\Money::format($s->remaining_amount) }}</p>
@if($s->upi_link)
<p style="margin:0 0 18px;font-size:14px;line-height:1.6;color:#475069;">On your phone, the button below opens your UPI app with the amount filled in. Their UPI ID is {{ $s->receiver->payable_upi }}.</p>
@include('core::mail.partials.button', ['url' => $s->upi_link, 'label' => 'Pay with UPI'])
<p style="margin:18px 0 0;font-size:14px;line-height:1.6;color:#475069;">Once paid, <a href="{{ $tripUrl }}" style="color:#3550E6;">mark it as paid on the trip</a> so the balances update.</p>
@else
@include('core::mail.partials.button', ['url' => $tripUrl, 'label' => 'See what you owe'])
@endif
@endsection
@section('reason')You get this because you are part of {{ $s->trip->name }} on TripLedger.@endsection
