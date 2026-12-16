@use('Modules\Expense\Models\Expense')
{{-- Short expense list for overview cards. Expects $expenses; $withTrip shows the trip name. --}}
@if($expenses->isEmpty())
    <p class="px-5 py-12 text-center text-slate-500">No expenses yet.</p>
@else
<ul class="divide-y divide-line-soft">
    @foreach($expenses as $expense)
        <li>
            <a href="{{ route('trips.show', ['trip' => $expense->trip_id, 'tab' => 'expenses', 'q' => $expense->title]) }}" class="flex items-center gap-3 px-5 py-3 transition-colors hover:bg-slate-50">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-control bg-slate-100 text-slate-500"><x-ui.icon :name="$expense->category?->icon_name ?? 'tag'" :size="17" /></span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate font-medium text-slate-900">{{ $expense->title }}</span>
                    <span class="block truncate text-[13px] text-slate-500">{{ $withTrip ? $expense->trip->name : ($expense->paidByMember?->display_name ?? 'Unknown') }} · {{ $expense->expense_date->format('j M') }}</span>
                </span>
                <span class="flex flex-col items-end gap-1">
                    <x-ui.money :value="$expense->amount" @class(['tnum font-medium', 'text-slate-900' => $expense->isApproved(), 'text-slate-400' => ! $expense->isApproved()]) />
                    @unless($expense->isApproved())<x-ui.badge :tone="Expense::STATUSES[$expense->approval_status]['tone']">{{ Expense::STATUSES[$expense->approval_status]['label'] }}</x-ui.badge>@endunless
                </span>
            </a>
        </li>
    @endforeach
</ul>
@endif
