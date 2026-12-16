@use('Modules\Trip\Models\Trip')
<x-app-layout title="Reports">
    <x-ui.page-header title="Reports" :description="'What your trips cost, and your part in it. '.$period->label().'.'">
        <x-slot:actions>@include('dashboard::partials.period', ['action' => route('reports.index')])</x-slot:actions>
    </x-ui.page-header>

    @if($rows->isEmpty())
        <div class="card">
            <x-ui.empty icon="chart-column" :title="$period->key === 'all' ? 'Nothing to report yet' : 'No spending in this period'" :text="$period->key === 'all' ? 'Reports build up as you add trips and expenses.' : 'Pick a longer period to see more.'">
                @if($period->key === 'all')<a href="{{ route('trips.create') }}" class="btn btn-primary">New trip</a>@else<a href="{{ route('reports.index') }}" class="btn btn-secondary">Show all time</a>@endif
            </x-ui.empty>
        </div>
    @else
        <section class="card mb-5">
            <div class="card-head"><div><h2 class="card-title">By trip</h2><p class="card-note">Approved group expenses. Balances are as of today.</p></div>
                <a href="{{ route('expenses.export', $period->query() + ['status' => 'approved']) }}" class="btn btn-secondary btn-sm"><x-ui.icon name="download" :size="15" />Export expenses</a></div>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead><tr><th>Trip</th><th class="num hidden md:table-cell">Expenses</th><th class="num">Group spend</th><th class="num hidden sm:table-cell">Your share</th><th class="num hidden sm:table-cell">You paid</th><th class="num">Balance</th></tr></thead>
                    <tbody>
                        @foreach($rows as $row)
                            <tr class="row-hover">
                                <td class="max-w-[45vw] sm:max-w-none">
                                    <a href="{{ route('trips.report', $row->trip) }}" class="block truncate font-medium text-slate-900 hover:underline">{{ $row->trip->name }}</a>
                                    <span class="block truncate text-[13px] text-slate-500">{{ $row->trip->date_range ?? Trip::STATUSES[$row->trip->status]['label'] }}</span>
                                </td>
                                <td class="num hidden md:table-cell">{{ $row->entries }}</td>
                                <td class="num"><x-ui.money :value="$row->group" class="font-medium text-slate-900" /></td>
                                <td class="num hidden sm:table-cell"><x-ui.money :value="$row->share" /></td>
                                <td class="num hidden sm:table-cell"><x-ui.money :value="$row->paid" /></td>
                                <td class="num">@if($row->net == 0)<span class="text-slate-400">Settled</span>@else<x-ui.money :value="$row->net" signed tone class="font-medium" />@endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot><tr><td>Total</td><td class="num hidden md:table-cell">{{ $totals->entries }}</td><td class="num"><x-ui.money :value="$totals->group" /></td><td class="num hidden sm:table-cell"><x-ui.money :value="$totals->share" /></td><td class="num hidden sm:table-cell"><x-ui.money :value="$totals->paid" /></td><td class="num"><x-ui.money :value="$totals->net" signed tone /></td></tr></tfoot>
                </table>
            </div>
        </section>

        <section class="card">
            <div class="card-head"><h2 class="card-title">By type of trip</h2></div>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead><tr><th>Type</th><th class="num">Trips</th><th class="num">Group spend</th><th class="num hidden sm:table-cell">Average per trip</th></tr></thead>
                    <tbody>
                        @foreach($types as $type)
                            <tr><td><span class="flex items-center gap-2.5 font-medium text-slate-900"><x-ui.icon :name="$type->icon" class="text-slate-400" />{{ $type->label }}</span></td><td class="num">{{ $type->trips }}</td><td class="num"><x-ui.money :value="$type->spend" /></td><td class="num hidden sm:table-cell"><x-ui.money :value="$type->spend / $type->trips" /></td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</x-app-layout>
