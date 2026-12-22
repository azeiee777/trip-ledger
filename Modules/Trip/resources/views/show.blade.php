<x-app-layout :title="$trip->name" :breadcrumbs="['Trips' => route('trips.index')]">
    @include('trip::partials.header')
    @if($trip->is_sample)
        <x-ui.alert tone="info" class="mb-5 mt-4" title="This is a sample trip">
            The people and expenses are made up. Try adding an expense, changing a split or recording a payment.
            @if($isAdmin)
                <x-slot:action>
                    <form method="POST" action="{{ route('trips.destroy', $trip) }}" data-confirm="Delete the sample trip?" data-confirm-body="Its made-up people and expenses go with it." data-confirm-action="Delete sample">@csrf @method('DELETE')
                        <button type="submit" class="btn btn-secondary btn-sm">Delete sample</button>
                    </form>
                </x-slot:action>
            @endif
        </x-ui.alert>
    @endif
    @include('trip::tabs.'.$tab)

    @if($canAddExpense)
        <x-ui.dialog id="add-expense" variant="drawer" title="Add expense" :description="$trip->name"
                     :open="request()->boolean('add') || old('_form') === 'expense'">
            <form method="POST" action="{{ route('trips.expenses.store', $trip) }}" enctype="multipart/form-data" class="flex min-h-0 flex-1 flex-col"
                  @include('expense::partials.form-state', ['expense' => null, 'members' => $formMembers])>
                @csrf
                <input type="hidden" name="_form" value="expense">
                <input type="hidden" name="_submission" value="{{ Str::uuid() }}">
                <div class="min-h-0 flex-1 overflow-y-auto p-5">
                    @include('expense::partials.form', ['expense' => null, 'members' => $formMembers])
                </div>
                <div class="flex items-center justify-end gap-2 border-t border-line-soft px-5 py-3.5 pb-[max(0.875rem,env(safe-area-inset-bottom))]">
                    <button type="button" class="btn btn-secondary" data-dialog-close>Cancel</button>
                    <button type="submit" class="btn btn-primary" :disabled="! canSubmit">@if($isAdmin)<span>Save expense</span>@else<span x-text="type === 'personal' ? 'Save expense' : 'Send for approval'"></span>@endif</button>
                </div>
            </form>
        </x-ui.dialog>
    @endif
</x-app-layout>
