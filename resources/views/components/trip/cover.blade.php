@props(['trip', 'live' => false, 'travels' => true])
{{-- The illustrated cover of a trip. travels lets it move between pages; only one cover per trip and page may. --}}
<div {{ $attributes->class(['cover', 'cover-live' => $live]) }} @if($travels) style="view-transition-name: trip-{{ $trip->id }}" @endif>{!! \App\Support\TripScene::for($trip) !!}{{ $slot }}</div>
