<x-app-layout title="Edit" :breadcrumbs="['Trips' => route('trips.index'), $trip->name => route('trips.show', $trip)]">
    <div class="mx-auto max-w-2xl">
        <x-ui.page-header title="Edit trip" />
        <form method="POST" action="{{ route('trips.update', $trip) }}" class="card">
            @csrf @method('PUT')
            @include('trip::partials.form')
            <div class="flex justify-end gap-2 border-t border-line-soft px-5 py-4 sm:px-6">
                <a href="{{ route('trips.show', $trip) }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Save changes</button>
            </div>
        </form>

        <section class="card mt-6 flex flex-wrap items-center justify-between gap-4 p-5 sm:px-6">
            <div class="min-w-0 flex-1 basis-64">
                <h2 class="font-semibold">Delete this trip</h2>
                <p class="mt-0.5 text-slate-500">Removes it for everyone, including its expenses, itinerary and settlements. To keep the records, set the status to Archived instead.</p>
            </div>
            <form method="POST" action="{{ route('trips.destroy', $trip) }}" data-confirm="Delete “{{ $trip->name }}”?" data-confirm-body="Everyone on the trip loses access to its expenses and settlements. You cannot undo this." data-confirm-action="Delete trip">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-danger-soft"><x-ui.icon name="trash-2" :size="16" />Delete trip</button>
            </form>
        </section>
    </div>
</x-app-layout>
