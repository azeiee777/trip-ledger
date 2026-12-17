@php
$open = $settlements->where('status', '!=', 'paid')->values();
$paid = $settlements->where('status', 'paid')->values();
$owing = $ledger->contains(fn ($row) => $row->net != 0);
$yours = $currentMember ? $open->filter(fn ($s) => in_array($currentMember->id, [$s->payer_member_id, $s->receiver_member_id], true)) : collect();
$ordered = $yours->concat($open->diff($yours));
@endphp

@if($unbalanced->isNotEmpty() && $isAdmin)
    <x-ui.alert tone="warning" class="mb-5" title="Some expenses are not fully split">
        The shares on {{ $unbalanced->count() === 1 ? 'this expense' : 'these expenses' }} do not add up to the amount, so balances are off. Open and save {{ $unbalanced->count() === 1 ? 'it' : 'each one' }} to correct the split:
        @foreach($unbalanced as $expense)<a href="{{ route('expenses.edit', $expense) }}" class="link">{{ $expense->title }}</a>{{ $loop->last ? '.' : ', ' }}@endforeach
    </x-ui.alert>
@endif

@if($outdated)
    <x-ui.alert tone="warning" class="mb-5" title="This payment plan is out of date">
        {{ $isAdmin ? 'It does not match the balances below, so hold off on paying. Recalculating keeps every payment already recorded.' : 'It does not match the balances below. Wait until the trip organiser has recalculated it before you pay.' }}
        @if($isAdmin)
            <x-slot:action>
                <form method="POST" action="{{ route('trips.settlements.calculate', $trip) }}">@csrf
                    <button type="submit" class="btn btn-primary btn-sm">Recalculate</button>
                </form>
            </x-slot:action>
        @endif
    </x-ui.alert>
@endif

<section class="card mb-5">
    <div class="card-head">
        <div>
            <h2 class="card-title">Who pays whom</h2>
            @if($open->isNotEmpty())<p class="card-note">{{ $open->count() }} {{ Str::plural('payment', $open->count()) }} left to settle everyone</p>@endif
        </div>
        @if($isAdmin && $settlements->isNotEmpty() && ! $outdated)
            <form method="POST" action="{{ route('trips.settlements.calculate', $trip) }}">@csrf
                <button type="submit" class="btn btn-secondary btn-sm" title="Work the plan out again from the current expenses"><x-ui.icon name="refresh-cw" :size="15" />Recalculate</button>
            </form>
        @endif
    </div>
    @if($ordered->isNotEmpty())
        <ul class="divide-y divide-line-soft">@foreach($ordered as $settlement)@include('settlement::partials.item')@endforeach</ul>
    @elseif($owing)
        <x-ui.empty icon="scale" title="Ready to settle up?" text="{{ $isAdmin ? 'TripLedger works out a short list of payments that clears every balance. The plan then follows any change to the expenses.' : 'The trip organiser has not created the payment plan yet. Balances below are already up to date.' }}">
            @if($isAdmin)
                <form method="POST" action="{{ route('trips.settlements.calculate', $trip) }}">@csrf
                    <button type="submit" class="btn btn-primary">Create payment plan</button>
                </form>
            @endif
        </x-ui.empty>
    @elseif($ledger->contains(fn ($row) => $row->paid > 0))
        <x-ui.empty icon="circle-check" title="Everyone is settled" text="No payments are due on this trip." />
    @else
        <x-ui.empty icon="scale" title="Nothing to settle yet" text="Balances appear once the first group expense is approved." />
    @endif
</section>

<section class="card mb-5">
    <div class="card-head"><h2 class="card-title">Balances</h2></div>
    @include('trip::partials.ledger', ['you' => $currentMember])
</section>

@if($paid->isNotEmpty())
    <section class="card">
        <div class="card-head"><h2 class="card-title">Settled payments</h2></div>
        <ul class="divide-y divide-line-soft">@foreach($paid as $settlement)@include('settlement::partials.item')@endforeach</ul>
    </section>
@endif
