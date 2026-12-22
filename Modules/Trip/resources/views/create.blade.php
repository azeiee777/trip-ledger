<x-app-layout title="New trip" :breadcrumbs="['Trips' => route('trips.index')]">
    <x-ui.page-header title="Where to next?" :description="$from ? 'Starting from '.$from->name.', with the same people. Change anything you like.' : null" />
    <form method="POST" action="{{ route('trips.store') }}" class="grid grid-cols-1 items-start gap-5 lg:grid-cols-[minmax(0,1fr)_380px]">
        @csrf
        <section class="card rise" style="--i:1">@include('trip::partials.form')</section>

        <section class="card rise p-6 sm:p-7 lg:sticky lg:top-[90px]" style="--i:2">
            <h2 class="text-[21px]">Who’s coming?</h2>
            <p class="mb-4 mt-1 text-slate-500">Pick people you know or type a new name. New people are saved, and you can add their phone or UPI ID later.</p>
            <label for="people" class="sr-only">People on this trip</label>
            <x-people.picker :people="$people" :picked="$picked" />
            <div class="mt-7 flex gap-2">
                <button type="submit" class="btn btn-primary btn-lg flex-1">Create trip</button>
                <a href="{{ route('trips.index') }}" class="btn btn-ghost btn-lg">Cancel</a>
            </div>
        </section>
    </form>
</x-app-layout>
