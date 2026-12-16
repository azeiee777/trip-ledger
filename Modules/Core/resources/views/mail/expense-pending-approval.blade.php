@extends('core::mail.partials.layout')
@section('title', 'An expense needs your approval')
@section('content')
<p style="margin:0;font-size:15px;line-height:1.6;">{{ $expense->createdBy?->name ?? 'A member' }} added an expense to {{ $trip->name }}. It counts towards balances once you approve it.</p>
@include('core::mail.partials.expense')
@include('core::mail.partials.button', ['url' => $reviewUrl, 'label' => 'Review expense'])
@endsection
@section('reason')You get this because you organise {{ $trip->name }}.@endsection
