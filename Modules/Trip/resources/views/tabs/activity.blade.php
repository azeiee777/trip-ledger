<section class="card">
    @if($logs->isEmpty())
        <x-ui.empty icon="activity" title="No activity yet" text="Expenses, payments and changes to the trip are listed here as they happen." />
    @else
        @include('dashboard::partials.activity-list', ['withTrip' => false])
        @if($logs->hasPages())<div class="border-t border-line-soft px-5 py-3">{{ $logs->links() }}</div>@endif
    @endif
</section>
