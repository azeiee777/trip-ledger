@props(['name', 'size' => 32])
@php
// Initials are drawn locally. An avatar service would receive every traveller's name.
$words = preg_split('/\s+/', trim($name)) ?: [];
$initials = mb_strtoupper(mb_substr($words[0] ?? '?', 0, 1).(count($words) > 1 && $size >= 28 ? mb_substr(end($words), 0, 1) : ''));
$tones = ['bg-navy-100 text-navy-700', 'bg-accent-100 text-accent-700', 'bg-slate-200 text-slate-700', 'bg-share-100 text-slate-800'];
$tone = $tones[crc32($name) % count($tones)];
@endphp
<span {{ $attributes->class(["inline-flex shrink-0 select-none items-center justify-center rounded-full font-medium", $tone]) }}
      style="width:{{ $size }}px;height:{{ $size }}px;font-size:{{ max(10, round($size * .375)) }}px" aria-hidden="true">{{ $initials }}</span>
