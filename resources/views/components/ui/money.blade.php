@props(['value', 'signed' => false, 'tone' => false, 'count' => false])
{{-- Paise are set lighter so the rupees read first. tone colours gains and debts, count runs the number up once. --}}
@php
[$sign, $whole, $fraction] = \Modules\Core\Support\Money::parts($value, $signed);
$minor = \Modules\Core\Support\Money::toMinor($value);
@endphp
<span @if($count) data-count="{{ $minor }}" @endif {{ $attributes->class(['whitespace-nowrap', 'text-success-600' => $tone && $minor > 0, 'text-danger-600' => $tone && $minor < 0]) }}>{{ $sign }}{{ config('ledger.currency.symbol') }}{{ $whole }}<span class="opacity-55">.{{ $fraction }}</span></span>
