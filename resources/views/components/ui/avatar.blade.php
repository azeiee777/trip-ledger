@props(['name', 'size' => 32])
@php
// Initials are drawn locally. An avatar service would receive every traveller's name.
$words = preg_split('/\s+/', trim($name)) ?: [];
$initials = mb_strtoupper(mb_substr($words[0] ?? '?', 0, 1).(count($words) > 1 && $size >= 28 ? mb_substr(end($words), 0, 1) : ''));
// The colour belongs to the name, so people are recognisable across pages
$tones = [['#DCE3FF', '#2A3FC4'], ['#FFE0D0', '#A93F16'], ['#D3F4E4', '#0A6643'], ['#FFE8B5', '#835200'], ['#F5D9EF', '#8A2873'], ['#D0EEF9', '#0A5F7A'], ['#E4DDFF', '#573AB8'], ['#FBD3D8', '#A02439']];
[$back, $ink] = $tones[crc32(mb_strtolower(trim($name))) % count($tones)];
@endphp
<span {{ $attributes->except('style')->class('inline-flex shrink-0 select-none items-center justify-center rounded-full font-display font-semibold') }}
      style="width:{{ $size }}px;height:{{ $size }}px;font-size:{{ max(10, round($size * .38)) }}px;background:{{ $back }};color:{{ $ink }};{{ $attributes->get('style') }}" aria-hidden="true">{{ $initials }}</span>
