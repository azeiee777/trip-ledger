<x-app-layout title="Activity">
    <x-ui.page-header title="Activity" description="Who did what, on all your trips." />
    <section class="card">
        @if($logs->isEmpty())
            <x-ui.empty icon="activity" title="No activity yet" text="Expenses, payments and changes to your trips are listed here as they happen." />
        @else
            @include('dashboard::partials.activity-list', ['withTrip' => true])
            @if($logs->hasPages())<div class="border-t border-line-soft px-5 py-3">{{ $logs->links() }}</div>@endif
        @endif
    </section>
</x-app-layout>
