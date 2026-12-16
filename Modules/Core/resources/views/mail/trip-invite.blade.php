@extends('core::mail.partials.layout')
@section('title', "You’re invited to {$trip->name}")
@section('content')
<p style="margin:0;font-size:15px;line-height:1.6;">{{ $trip->owner?->name ?? 'Someone' }} added you to {{ collect([$trip->name, $trip->destination, $trip->date_range])->filter()->implode(', ') }}. On TripLedger you can see what was spent, what your share is, and whom to pay.</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:22px 0;background:#F6F7F9;border-radius:8px;"><tr><td align="center" style="padding:18px;">
    <p style="margin:0 0 4px;font-size:13px;color:#64748B;">Your join code</p>
    <p style="margin:0;font-size:30px;font-weight:600;letter-spacing:6px;color:#0F172A;">{{ $otp }}</p>
</td></tr></table>
@include('core::mail.partials.button', ['url' => $verifyUrl, 'label' => 'Join trip'])
<p style="margin:20px 0 0;font-size:14px;line-height:1.6;color:#64748B;">Enter the code together with this email address. It works for 7 days. Already on TripLedger? Sign in and the invite is on your dashboard.</p>
@endsection
@section('reason')If you don’t know the person who invited you, ignore this email. Nobody can join in your name without the code.@endsection
