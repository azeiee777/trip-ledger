<x-app-layout title="Settlements">
    <x-ui.page-header title="Settlements" description="What you owe and what you are owed, across every trip." />

    <div class="card mb-5">@include('settlement::partials.position', ['detailed' => true])</div>

    @foreach($outdated as $trip)
        <x-ui.alert tone="warning" class="mb-5" :title="'The payment plan for '.$trip->name.' is out of date'">
            {{ $trip->isManagedBy(auth()->user()) ? 'Recalculate it before anyone pays. Recorded payments are kept.' : 'Wait until the organiser has recalculated it before you pay.' }} Your balance above is correct.
            <x-slot:action><a href="{{ route('trips.show', ['trip' => $trip, 'tab' => 'settlement']) }}" class="btn btn-secondary btn-sm">Open trip</a></x-slot:action>
        </x-ui.alert>
    @endforeach

    @foreach([['You pay', $toPay], ['You collect', $toCollect]] as [$heading, $items])
        @if($items->isNotEmpty())
            <section class="card mb-5">
                <div class="card-head"><h2 class="card-title">{{ $heading }}</h2><x-ui.money :value="$items->sum('remaining_amount')" class="font-semibold text-slate-900" /></div>
                <ul class="divide-y divide-line-soft">@foreach($items as $settlement)@include('settlement::partials.item', ['showTrip' => true])@endforeach</ul>
            </section>
        @endif
    @endforeach

    @if($unplanned->isNotEmpty())
        <section class="card mb-5">
            <div class="card-head"><div><h2 class="card-title">Waiting for a payment plan</h2><p class="card-note">The trip organiser creates the plan when the group is ready to settle.</p></div></div>
            <ul class="divide-y divide-line-soft">
                @foreach($unplanned as $row)
                    <li class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2 px-5 py-3.5">
                        <a href="{{ route('trips.show', ['trip' => $row->trip, 'tab' => 'settlement']) }}" class="font-medium text-slate-900 hover:underline">{{ $row->trip->name }}</a>
                        <span class="flex items-center gap-4"><span class="text-slate-500">{{ $row->net > 0 ? 'You get back' : 'You owe' }}</span><x-ui.money :value="$row->net" signed tone class="tnum font-medium" />
                        @if($row->trip->isManagedBy(auth()->user()))<a href="{{ route('trips.show', ['trip' => $row->trip, 'tab' => 'settlement']) }}" class="btn btn-secondary btn-sm">Settle up</a>@endif</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if($balances->isEmpty() && $toPay->isEmpty() && $toCollect->isEmpty())
        <div class="card mb-5"><x-ui.empty icon="circle-check" title="You’re all settled" text="Nobody owes you anything and you owe nothing." /></div>
    @endif

    @if($history->isNotEmpty())
        <section class="card">
            <div class="card-head"><h2 class="card-title">History</h2></div>
            <ul class="divide-y divide-line-soft">@foreach($history as $settlement)@include('settlement::partials.item', ['showTrip' => true])@endforeach</ul>
        </section>
    @endif
</x-app-layout>
