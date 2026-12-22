<x-app-layout title="Edit expense" :breadcrumbs="['Trips' => route('trips.index'), $trip->name => route('trips.show', ['trip' => $trip, 'tab' => 'expenses'])]">
    @php $isAdmin = $trip->isManagedBy(auth()->user()); @endphp
    <div class="mx-auto max-w-2xl">
        <x-ui.page-header title="Edit expense" :description="$isAdmin ? 'Balances and the settlement plan update when you save.' : 'Your changes go to the trip organiser for approval.'" />

        @if($expense->approval_status === 'rejected')
            <x-ui.alert tone="danger" title="This expense was rejected" class="mb-5">{{ $expense->rejection_reason ?: 'No reason was given.' }} @unless($isAdmin) Change it and save to ask again.@endunless</x-ui.alert>
        @endif

        <form method="POST" action="{{ route('expenses.update', $expense) }}" enctype="multipart/form-data" class="card" @include('expense::partials.form-state')>
            @csrf @method('PUT')
            <input type="hidden" name="_form" value="expense">
            <div class="p-5 sm:p-6">@include('expense::partials.form')</div>
            <div class="flex items-center justify-end gap-2 px-6 pb-7 sm:px-8">
                <a href="{{ route('trips.show', ['trip' => $trip, 'tab' => 'expenses']) }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary" :disabled="! canSubmit">Save changes</button>
            </div>
        </form>

        <div class="mt-5 flex justify-center">
            <form method="POST" action="{{ route('expenses.destroy', $expense) }}" data-confirm="Delete “{{ $expense->title }}”?" data-confirm-body="{{ \Modules\Core\Support\Money::format($expense->amount) }} comes off the trip and balances are worked out again." data-confirm-action="Delete expense">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-ghost !text-danger-600"><x-ui.icon name="trash-2" :size="16" />Delete expense</button>
            </form>
        </div>
    </div>
</x-app-layout>
