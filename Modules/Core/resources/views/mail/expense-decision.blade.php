@extends('core::mail.partials.layout')
@section('title', $decision === 'approved' ? 'Your expense was approved' : 'Your expense was not approved')
@section('content')
<p style="margin:0;font-size:15px;line-height:1.6;">{{ $decision === 'approved' ? 'It now counts towards everyone’s balance.' : 'It stays out of the group’s balances. You can edit it and send it for approval again.' }}</p>
@if($decision !== 'approved' && $reason)
<p style="margin:18px 0 0;padding:12px 16px;background:#FEF3F2;border-radius:8px;font-size:14px;line-height:1.6;color:#0F172A;"><span style="color:#A61F25;">Reason:</span> {{ $reason }}</p>
@endif
@include('core::mail.partials.expense')
@include('core::mail.partials.button', ['url' => route('trips.show', ['trip' => $trip, 'tab' => 'expenses']), 'label' => 'Open trip'])
@endsection
@section('reason')You get this because you added an expense to {{ $trip->name }}.@endsection
