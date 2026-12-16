<x-app-layout title="New trip" :breadcrumbs="['Trips' => route('trips.index')]">
    <div class="mx-auto max-w-2xl">
        <x-ui.page-header title="New trip" description="You can add people and expenses right after this." />
        <form method="POST" action="{{ route('trips.store') }}" class="card">
            @csrf
            @include('trip::partials.form')
            <div class="flex justify-end gap-2 border-t border-line-soft px-5 py-4 sm:px-6">
                <a href="{{ route('trips.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Create trip</button>
            </div>
        </form>
    </div>
</x-app-layout>
