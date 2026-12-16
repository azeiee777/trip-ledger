@php $tabUrl = route('trips.show', $trip); @endphp
@if($isAdmin && $pendingCount && $filters->status !== 'pending_approval')
    <x-ui.alert tone="warning" class="mb-4" :title="$pendingCount.' '.Str::plural('expense', $pendingCount).' '.($pendingCount === 1 ? 'needs' : 'need').' your approval'">
        {{ $pendingCount === 1 ? 'It counts towards balances once you approve it.' : 'They count towards balances once you approve them.' }}
        <x-slot:action><a href="{{ route('trips.show', ['trip' => $trip, 'tab' => 'expenses', 'status' => 'pending_approval']) }}" class="btn btn-secondary btn-sm">Review</a></x-slot:action>
    </x-ui.alert>
@endif
<div class="card">
    @if($expenses->isEmpty() && ! $filters->active())
        <x-ui.empty icon="receipt-text" title="No expenses yet" text="Record what was paid, by whom, and who shares it. Balances follow from there.">
            @if($canAddExpense)<button type="button" class="btn btn-primary" data-dialog-open="add-expense"><x-ui.icon name="plus" :size="16" />Add expense</button>@endif
        </x-ui.empty>
    @else
        @include('expense::partials.filters', ['action' => $tabUrl, 'hidden' => ['tab' => 'expenses'], 'people' => $allMembers])
        @if($expenses->isEmpty())
            <x-ui.empty icon="search" title="No expenses match" text="Try another search or remove a filter."><a href="{{ $tabUrl }}?tab=expenses" class="btn btn-secondary">Clear filters</a></x-ui.empty>
        @else
            @include('expense::partials.table')
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line-soft px-5 py-3">
                <p class="text-slate-500">{{ $filters->active() ? 'Approved group spend in this view' : 'Approved group spend' }} <x-ui.money :value="$matchingTotal" class="ml-1 font-semibold text-slate-900" /></p>
                {{ $expenses->links() }}
            </div>
        @endif
    @endif
</div>
