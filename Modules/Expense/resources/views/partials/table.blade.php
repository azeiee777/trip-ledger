@use('Modules\Expense\Models\Expense')
@use('Modules\Core\Support\LocalTime')
{{-- Expense table with expandable details. Expects $expenses, $filters; $showTrip adds the trip name. --}}
@php $showTrip ??= false; @endphp
<div class="overflow-x-auto">
<table class="table">
    <thead>
        <tr>
            <x-ui.sort column="title" :$filters>Expense</x-ui.sort>
            <x-ui.sort column="date" :$filters class="hidden sm:table-cell">Date</x-ui.sort>
            <th class="hidden md:table-cell">Paid by</th>
            <x-ui.sort column="amount" :$filters numeric>Amount</x-ui.sort>
            <th class="w-px"><span class="sr-only">Actions</span></th>
        </tr>
    </thead>
    @foreach($expenses as $expense)
        @php
            $status = Expense::STATUSES[$expense->approval_status];
            $canEdit = auth()->user()->can('update', $expense);
            $canReview = $expense->isPendingApproval() && auth()->user()->can('review', $expense);
            $payer = $expense->paidByMember?->display_name ?? 'Unknown';
        @endphp
        <tbody x-data="{ open: {{ (int) request('open') === $expense->id ? 'true' : 'false' }} }" id="expense-{{ $expense->id }}" class="scroll-mt-24 border-b border-line-soft last:border-b-0">
            <tr class="row-hover cursor-pointer" @click="if (! $event.target.closest('a, button, form, dialog')) open = ! open">
                <td class="max-w-0 w-full sm:min-w-[220px]">
                    <div class="flex items-center gap-3">
                        <span class="tile h-10 w-10" title="{{ $expense->category?->name ?? 'No category' }}"><x-ui.icon :name="$expense->category?->icon_name ?? 'tag'" :size="17" /></span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <button type="button" class="max-w-full truncate rounded text-left font-medium text-slate-900" @click="open = ! open" :aria-expanded="open" title="Show details">{{ $expense->title }}</button>
                                @unless($expense->isApproved())<x-ui.badge :tone="$status['tone']">{{ $status['label'] }}</x-ui.badge>@endunless
                                @if($expense->isPersonal())<x-ui.badge><x-ui.icon name="lock" :size="11" />Personal</x-ui.badge>@endif
                                @if($expense->comments->isNotEmpty())<button type="button" @click="open = true" class="inline-flex items-center gap-1 rounded text-[12px] font-medium text-slate-500 hover:text-accent-600" title="{{ $expense->comments->count() }} {{ Str::plural('comment', $expense->comments->count()) }}"><x-ui.icon name="message-circle" :size="14" />{{ $expense->comments->count() }}</button>@endif
                                @if($expense->receipt_image)<a href="{{ route('expenses.receipt', $expense) }}" target="_blank" rel="noopener" class="rounded text-slate-400 hover:text-accent-600" title="Open receipt" aria-label="Open the receipt for {{ $expense->title }}"><x-ui.icon name="paperclip" :size="15" /></a>@endif
                            </div>
                            <p class="truncate text-[13px] text-slate-500">
                                @if($showTrip)<a href="{{ route('trips.show', ['trip' => $expense->trip, 'tab' => 'expenses']) }}" class="hover:text-slate-900 hover:underline">{{ $expense->trip->name }}</a><span class="sm:hidden"> · {{ $expense->expense_date->format('j M') }}</span>
                                @else<span class="sm:hidden">{{ $expense->expense_date->format('j M') }} · {{ $payer }}</span><span class="hidden sm:inline">{{ $expense->category?->name ?? 'No category' }}</span>@endif
                            </p>
                        </div>
                    </div>
                </td>
                <td class="tnum hidden whitespace-nowrap sm:table-cell">{{ $expense->expense_date->format('j M Y') }}</td>
                <td class="hidden md:table-cell"><span class="flex items-center gap-2 whitespace-nowrap"><x-ui.avatar :name="$payer" :size="24" />{{ $payer }}</span></td>
                <td class="num"><x-ui.money :value="$expense->amount" @class(['font-medium', 'text-slate-900' => $expense->isApproved(), 'text-slate-500' => $expense->isPendingApproval(), 'text-slate-400 line-through' => $expense->approval_status === 'rejected']) />@if($expense->currency)<span class="tnum block text-[12px] text-slate-400" title="Paid in {{ $expense->currency }} at ₹{{ (float) $expense->exchange_rate }}">{{ \Modules\Core\Support\Currencies::format($expense->original_amount, $expense->currency) }}</span>@endif</td>
                <td class="!pl-0">
                    <div class="flex items-center justify-end gap-1">
                        @if($canReview)
                            <form method="POST" action="{{ route('expenses.approve', $expense) }}" class="hidden sm:block">@csrf<button type="submit" class="btn btn-secondary btn-sm">Approve</button></form>
                        @endif
                        @if($canEdit || $canReview)
                            <x-ui.menu width="w-44">
                                <x-slot:trigger><button type="button" class="btn btn-ghost btn-icon btn-sm" aria-haspopup="true" :aria-expanded="open" aria-label="Actions for {{ $expense->title }}"><x-ui.icon name="ellipsis" :size="17" /></button></x-slot:trigger>
                                @if($canReview)
                                    <form method="POST" action="{{ route('expenses.approve', $expense) }}" class="sm:hidden">@csrf<button type="submit" class="menu-item"><x-ui.icon name="check" :size="16" />Approve</button></form>
                                    <button type="button" class="menu-item" data-dialog-open="reject-{{ $expense->id }}"><x-ui.icon name="x" :size="16" />Reject…</button>
                                @endif
                                @if($canEdit)
                                    <a href="{{ route('expenses.edit', $expense) }}" class="menu-item"><x-ui.icon name="pencil" :size="16" />Edit</a>
                                    <form method="POST" action="{{ route('expenses.destroy', $expense) }}" data-confirm="Delete “{{ $expense->title }}”?" data-confirm-body="{{ \Modules\Core\Support\Money::format($expense->amount) }} comes off the trip and balances are worked out again." data-confirm-action="Delete expense">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="menu-item menu-item-danger"><x-ui.icon name="trash-2" :size="16" />Delete</button>
                                    </form>
                                @endif
                            </x-ui.menu>
                        @endif
                    </div>
                </td>
            </tr>
            <tr>
                <td colspan="5" class="!h-auto !border-b-0 !p-0"><div class="fold" :class="open && 'is-open'"><div>
                    <div class="mx-5 mb-5 mt-1 grid grid-cols-1 gap-x-10 gap-y-4 rounded-card bg-slate-50 p-4 sm:ml-12 sm:grid-cols-2">
                        <div>
                            <p class="mb-2 text-[13px] font-medium text-slate-500">
                                {{ $expense->isPersonal() ? 'Not shared' : 'Split · '.$expense->split_label }}@if($expense->carGroup), {{ $expense->carGroup->name }}@endif
                            </p>
                            @if($expense->isPersonal())
                                <p>This expense is for {{ $payer }} only and does not affect anyone’s balance.</p>
                            @else
                                <ul class="space-y-1.5">
                                    @foreach($expense->splits->where('is_excluded', false) as $split)
                                        <li class="flex items-baseline justify-between gap-4"><span class="truncate text-slate-900">{{ $split->member?->display_name ?? 'Former member' }}</span><span class="tnum shrink-0">@if($split->share_percentage)<span class="mr-2 text-slate-400">{{ (float) $split->share_percentage }}%</span>@endif<x-ui.money :value="$split->share_amount" /></span></li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                        <dl class="space-y-1.5 text-[13px]">
                            @foreach(array_filter([
                                'Paid by' => $payer,
                                'Category' => $expense->category?->name,
                                'Added by' => $expense->createdBy?->name,
                                'Added on' => LocalTime::at($expense->created_at)?->format('j M Y, g:i A'),
                                'Note' => $expense->note,
                                'Rejected because' => $expense->approval_status === 'rejected' ? ($expense->rejection_reason ?: 'No reason given') : null,
                            ]) as $label => $value)
                                <div class="flex gap-3"><dt class="w-28 shrink-0 text-slate-500">{{ $label }}</dt><dd class="min-w-0 text-slate-900 [overflow-wrap:anywhere]">{{ $value }}</dd></div>
                            @endforeach
                        </dl>
                        @php $canComment = auth()->user()->can('comment', $expense); @endphp
                        @if($expense->comments->isNotEmpty() || $canComment)
                            <div class="border-t border-line pt-4 sm:col-span-2">
                                <p class="mb-2 text-[13px] font-medium text-slate-500">Comments</p>
                                @if($expense->comments->isNotEmpty())
                                    <ul class="mb-3 space-y-3">
                                        @foreach($expense->comments as $comment)
                                            <li class="flex gap-2.5">
                                                <x-ui.avatar :name="$comment->user?->name ?? 'Former member'" :size="26" />
                                                <div class="min-w-0 flex-1">
                                                    <p class="text-[13px]"><span class="font-medium text-slate-900">{{ $comment->user?->name ?? 'Former member' }}</span> <span class="text-slate-400">· {{ $comment->created_at->diffForHumans() }}</span></p>
                                                    <p class="whitespace-pre-line text-slate-700 [overflow-wrap:anywhere]">{{ $comment->body }}</p>
                                                </div>
                                                @if($comment->user_id === auth()->id() || $expense->trip?->isManagedBy(auth()->user()))
                                                    <form method="POST" action="{{ route('expenses.comments.destroy', $comment) }}" data-confirm="Remove this comment?" data-confirm-body="It is removed for everyone on the trip." data-confirm-action="Remove">@csrf @method('DELETE')
                                                        <button type="submit" class="btn btn-ghost btn-icon btn-sm text-slate-400" aria-label="Remove comment"><x-ui.icon name="x" :size="14" /></button>
                                                    </form>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                                @if($canComment)
                                    <form method="POST" action="{{ route('expenses.comments.store', $expense) }}" class="flex items-end gap-2">
                                        @csrf
                                        <label for="comment-{{ $expense->id }}" class="sr-only">Comment on {{ $expense->title }}</label>
                                        <textarea id="comment-{{ $expense->id }}" name="body" rows="1" maxlength="1000" required placeholder="Ask about it or add a detail…" class="textarea min-h-[40px] flex-1 !py-2"></textarea>
                                        <button type="submit" class="btn btn-secondary btn-sm !h-10">Send</button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </div>
                </div></div></td>
            </tr>
        </tbody>
    @endforeach
</table>
</div>

@foreach($expenses as $expense)
    @if($expense->isPendingApproval() && auth()->user()->can('review', $expense))
        <x-ui.dialog id="reject-{{ $expense->id }}" title="Reject “{{ $expense->title }}”" description="It stays out of the group’s balances. {{ $expense->createdBy?->name ?? 'The person who added it' }} can change it and ask again.">
            <form method="POST" action="{{ route('expenses.reject', $expense) }}" class="p-5">
                @csrf
                <x-ui.textarea name="reason" id="reason-{{ $expense->id }}" label="Reason" maxlength="500" rows="3" placeholder="Already added yesterday" data-autofocus optional />
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" class="btn btn-secondary" data-dialog-close>Cancel</button>
                    <button type="submit" class="btn btn-danger">Reject expense</button>
                </div>
            </form>
        </x-ui.dialog>
    @endif
@endforeach
