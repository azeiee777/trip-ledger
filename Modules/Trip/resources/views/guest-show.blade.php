@use('Modules\Trip\Models\Trip')
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>@include('layouts.partials.head', ['title' => $trip->name])</head>
<body>
<header class="border-b border-line bg-white">
    <div class="mx-auto flex h-[60px] max-w-4xl items-center justify-between gap-4 px-4 sm:px-6">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-base font-semibold tracking-tight text-slate-900"><x-ui.logo /><span class="hidden sm:inline">TripLedger</span></a>
        <div class="flex items-center gap-2"><a href="{{ route('login') }}" class="btn btn-ghost btn-sm">Sign in</a><a href="{{ route('register') }}" class="btn btn-primary btn-sm">Create account</a></div>
    </div>
</header>
<main class="mx-auto max-w-4xl px-4 py-6 sm:px-6 sm:py-8">
    <x-ui.page-header :title="$trip->name">
        <p class="mt-0.5 flex flex-wrap gap-x-4 gap-y-1 text-slate-500">
            @if($trip->destination)<span>{{ $trip->destination }}</span>@endif
            @if($trip->date_range)<span>{{ $trip->date_range }}</span>@endif
            <span>Viewing as {{ $member->display_name }}</span>
        </p>
        <x-slot:actions><x-ui.badge :tone="Trip::STATUSES[$trip->status]['tone']">{{ Trip::STATUSES[$trip->status]['label'] }}</x-ui.badge></x-slot:actions>
    </x-ui.page-header>

    <x-ui.alert class="mb-5" title="This view lasts as long as this browser session">
        Create an account with the email you were invited with to keep access, add expenses and settle up.
        <x-slot:action><a href="{{ route('register') }}" class="btn btn-secondary btn-sm hidden sm:inline-flex">Create account</a></x-slot:action>
    </x-ui.alert>

    @php $me = $ledger->get($member->id); @endphp
    <dl class="card mb-5 grid grid-cols-3 divide-x divide-line-soft">
        <div class="p-4 sm:p-5"><dt class="text-[13px] text-slate-500">Group spend</dt><dd class="mt-1"><x-ui.money :value="$trip->total_spend" class="font-semibold text-slate-900 sm:text-xl" /></dd></div>
        <div class="p-4 sm:p-5"><dt class="text-[13px] text-slate-500">Your share</dt><dd class="mt-1"><x-ui.money :value="$me?->share ?? 0" class="font-semibold text-slate-900 sm:text-xl" /></dd></div>
        <div class="p-4 sm:p-5"><dt class="text-[13px] text-slate-500">Your balance</dt><dd class="mt-1"><x-ui.money :value="$me?->net ?? 0" signed tone class="font-semibold sm:text-xl" /></dd></div>
    </dl>

    <section class="card mb-5"><div class="card-head"><h2 class="card-title">Balances</h2></div>@include('trip::partials.ledger', ['you' => $member])</section>

    @if($settlements->isNotEmpty())
        <section class="card mb-5"><div class="card-head"><h2 class="card-title">Settlements</h2></div><ul class="divide-y divide-line-soft">@foreach($settlements as $settlement)@include('settlement::partials.item', ['readonly' => true])@endforeach</ul></section>
    @endif

    <section class="card">
        <div class="card-head"><h2 class="card-title">Expenses</h2></div>
        @if($expenses->isEmpty())
            <p class="px-5 py-12 text-center text-slate-500">No approved expenses yet.</p>
        @else
            <ul class="divide-y divide-line-soft">
                @foreach($expenses as $expense)
                    <li class="flex items-center gap-3 px-5 py-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-control bg-slate-100 text-slate-500"><x-ui.icon :name="$expense->category?->icon_name ?? 'tag'" :size="17" /></span>
                        <span class="min-w-0 flex-1"><span class="block truncate font-medium text-slate-900">{{ $expense->title }}</span><span class="block truncate text-[13px] text-slate-500">{{ $expense->paidByMember?->display_name }} · {{ $expense->expense_date->format('j M Y') }}</span></span>
                        <x-ui.money :value="$expense->amount" class="tnum font-medium text-slate-900" />
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</main>
@include('layouts.partials.toasts')
</body>
</html>
