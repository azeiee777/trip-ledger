<x-app-layout title="Report" :breadcrumbs="['Trips' => route('trips.index'), $trip->name => route('trips.show', $trip)]">
    @include('trip::partials.header', ['tab' => 'report'])

    @if($expenses->isEmpty())
        <div class="card"><x-ui.empty icon="chart-column" title="Nothing to report yet" text="The report fills in once group expenses are approved." /></div>
    @else
        <div class="no-print mb-5 flex flex-wrap items-center justify-between gap-3">
            <p class="text-slate-500">{{ $expenses->count() }} {{ Str::plural('expense', $expenses->count()) }}, <x-ui.money :value="$expenses->sum('amount')" class="font-medium text-slate-900" /> in total</p>
            <div class="flex gap-2">
                <button type="button" class="btn btn-secondary btn-sm" onclick="window.print()">Print</button>
                <a href="{{ route('trips.export-pdf', $trip) }}" class="btn btn-primary btn-sm"><x-ui.icon name="download" :size="15" />Download PDF</a>
            </div>
        </div>

        <section class="card mb-5"><div class="card-head"><h2 class="card-title">Balances</h2></div>@include('trip::partials.ledger', ['you' => null])</section>

        <div class="mb-5 grid grid-cols-1 gap-5 lg:grid-cols-2">
            <section class="card"><div class="card-head"><h2 class="card-title">Spend by category</h2></div><div class="px-5 py-4"><x-ui.bars :items="$categories->map(fn ($c) => ['label' => $c['name'], 'value' => $c['total']])" /></div></section>
            <section class="card">
                <div class="card-head"><h2 class="card-title">Spend by day</h2></div>
                <div class="max-h-[420px] overflow-y-auto px-5 py-4"><x-ui.bars :items="$days->map(fn ($d) => ['label' => $d['date']->format('D, j M Y'), 'value' => $d['total']])" /></div>
            </section>
        </div>

        @if($settlements->isNotEmpty())
            <section class="card mb-5"><div class="card-head"><h2 class="card-title">Settlements</h2></div><ul class="divide-y divide-line-soft">@foreach($settlements as $settlement)@include('settlement::partials.item', ['readonly' => true])@endforeach</ul></section>
        @endif

        <section class="card">
            <div class="card-head"><h2 class="card-title">All expenses</h2></div>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead><tr><th>Expense</th><th class="hidden sm:table-cell">Date</th><th class="hidden md:table-cell">Paid by</th><th class="hidden lg:table-cell">Split between</th><th class="num">Amount</th></tr></thead>
                    <tbody>
                        @foreach($expenses as $expense)
                            @php $sharers = $expense->splits->where('is_excluded', false)->map(fn ($s) => $s->member?->display_name ?? 'Former member'); @endphp
                            <tr>
                                <td><span class="block font-medium text-slate-900">{{ $expense->title }}</span><span class="block text-[13px] text-slate-500">{{ $expense->category?->name ?? 'No category' }}<span class="sm:hidden"> · {{ $expense->expense_date->format('j M') }}</span></span></td>
                                <td class="tnum hidden whitespace-nowrap sm:table-cell">{{ $expense->expense_date->format('j M Y') }}</td>
                                <td class="hidden md:table-cell">{{ $expense->paidByMember?->display_name }}</td>
                                <td class="hidden max-w-[260px] truncate lg:table-cell" title="{{ $sharers->implode(', ') }}">{{ $expense->carGroup?->name ?? $sharers->implode(', ') }}</td>
                                <td class="num"><x-ui.money :value="$expense->amount" class="font-medium text-slate-900" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot><tr><td>Total</td><td class="hidden sm:table-cell"></td><td class="hidden md:table-cell"></td><td class="hidden lg:table-cell"></td><td class="num"><x-ui.money :value="$expenses->sum('amount')" /></td></tr></tfoot>
                </table>
            </div>
        </section>
    @endif
</x-app-layout>
