<x-app-layout title="Expenses">
    <x-ui.page-header title="Expenses" description="Everything recorded on your trips.">
        <x-slot:actions>
            <a href="{{ route('expenses.export', request()->except('page')) }}" class="btn btn-secondary"><x-ui.icon name="download" :size="16" />Export CSV</a>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="segmented">
            @php $base = request()->except(['page', 'mine', 'status', 'split']); @endphp
            @foreach([
                ['All', [], ! $filters->mine && ! $filters->status && $filters->split !== 'personal'],
                ['Paid by me', ['mine' => 1], $filters->mine],
                ['Needs approval', ['status' => 'pending_approval'], $filters->status === 'pending_approval' && ! $filters->mine],
                ['Personal', ['split' => 'personal'], $filters->split === 'personal' && ! $filters->mine],
            ] as [$label, $query, $here])
                <a href="{{ route('expenses.index', $base + $query) }}" class="segment" @if($here) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </div>
        <p class="text-slate-500">Approved group spend <x-ui.money :value="$matchingTotal" class="ml-1 text-base font-semibold text-slate-900" /></p>
    </div>

    <div class="card">
        @include('expense::partials.filters', ['action' => route('expenses.index'), 'hidden' => $filters->mine ? ['mine' => 1] : []])
        @if($expenses->isEmpty())
            @if($filters->active())
                <x-ui.empty icon="search" title="No expenses match" text="Try another search or remove a filter."><a href="{{ route('expenses.index') }}" class="btn btn-secondary">Clear filters</a></x-ui.empty>
            @else
                <x-ui.empty icon="receipt-text" title="No expenses yet" text="Open a trip to record the first one. Everything you add shows up here.">
                    <a href="{{ route('trips.index') }}" class="btn btn-primary">Go to trips</a>
                </x-ui.empty>
            @endif
        @else
            @include('expense::partials.table', ['showTrip' => true])
            @if($expenses->hasPages())<div class="border-t border-line-soft px-5 py-3">{{ $expenses->links() }}</div>@endif
        @endif
    </div>
</x-app-layout>
