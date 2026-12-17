@use('Modules\Settlement\Models\Settlement')
{{-- Edit, settle, merge and remove. Included from person.blade.php and uses its variables. --}}
@if($canEdit)
    <x-ui.dialog id="edit-person" :title="'Edit '.$person->name" description="Changes show up on every trip they are on." width="sm:max-w-lg"
                 :open="request()->boolean('edit') || ($errors->person->any() && old('_person') === (string) $person->id)">
        <form method="POST" action="{{ route('people.update', $person) }}">
            @csrf @method('PUT')
            <input type="hidden" name="_person" value="{{ $person->id }}">
            @include('member::partials.form', ['subject' => $person])
        </form>
    </x-ui.dialog>
@endif

@if($account->due->isNotEmpty())
    @php
        $count = $account->due->count();
        $upi = $dueNet < 0 ? $account->due->firstWhere('viewer_pays', true)?->receiver->payable_upi : null;
    @endphp
    <x-ui.dialog id="settle-person" :title="'Settle up with '.$first" :open="$errors->settle->any()">
        <form method="POST" action="{{ route('people.settle', $person) }}">
            @csrf
            <input type="hidden" name="expected" value="{{ $dueNet }}">
            <div class="space-y-5 px-6 py-5">
                <div class="rounded-[16px] bg-slate-50 px-5 py-4">
                    @if($count > 1)
                        <ul class="mb-3 space-y-1.5 border-b border-line pb-3">
                            @foreach($account->due as $s)
                                <li class="flex justify-between gap-4"><span class="truncate">{{ $s->trip->name }}</span><x-ui.money :value="$s->viewer_pays ? -$s->remaining_amount : $s->remaining_amount" signed class="tnum" /></li>
                            @endforeach
                        </ul>
                    @endif
                    <p class="flex items-baseline justify-between gap-4">
                        <span class="font-medium text-slate-900">{{ $dueNet > 0 ? "{$first} pays you" : ($dueNet < 0 ? "You pay {$first}" : 'It evens out') }}</span>
                        <x-ui.money :value="abs($between)" class="figure text-2xl" />
                    </p>
                </div>
                <p>This marks {{ $count === 1 ? 'the payment' : "all {$count} payments" }} between you as paid in full. For part of the amount, use Record payment on a single trip.</p>
                @if($upi)
                    <a class="btn btn-secondary w-full" href="upi://pay?{{ http_build_query(['pa' => $upi, 'pn' => $person->name, 'am' => number_format(abs($between), 2, '.', ''), 'tn' => 'TripLedger', 'cu' => 'INR'], '', '&', PHP_QUERY_RFC3986) }}" title="Opens a UPI app on your phone"><x-ui.icon name="smartphone" :size="16" />Pay with UPI first</a>
                @endif
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <x-ui.select name="payment_method" id="settle-method" label="Paid by" bag="settle" :options="Settlement::METHODS" required />
                    <x-ui.input name="payment_note" id="settle-note" label="Note" bag="settle" maxlength="200" optional />
                </div>
            </div>
            <div class="flex justify-end gap-2 px-6 pb-6">
                <button type="button" class="btn btn-secondary" data-dialog-close>Cancel</button>
                <button type="submit" class="btn btn-primary">Mark as settled</button>
            </div>
        </form>
    </x-ui.dialog>
@endif

@if($mergeTargets->isNotEmpty() || $canDelete)
    <x-ui.dialog id="more-person" :title="$person->name" :open="$errors->merge->any()">
        @if($mergeTargets->isNotEmpty())
            <form method="POST" action="{{ route('people.merge', $person) }}" class="px-6 py-5">
                @csrf
                <h3 class="text-base">Is this someone you already have?</h3>
                <p class="mb-4 mt-1">Their trips move to the record you keep and this one disappears. Amounts do not change.</p>
                <x-ui.select name="into" id="merge-into" label="Keep" bag="merge" placeholder="Choose a person"
                             :options="$mergeTargets->mapWithKeys(fn ($p) => [$p->id => $p->name.($p->hasAccount() ? ' (has an account)' : '')])" required />
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" class="btn btn-secondary" data-dialog-close>Cancel</button>
                    <button type="submit" class="btn btn-primary">Merge into one</button>
                </div>
            </form>
        @endif
        @if($canDelete)
            <form method="POST" action="{{ route('people.destroy', $person) }}" class="border-t border-line-soft px-6 py-5">
                @csrf @method('DELETE')
                <p class="mb-3">{{ $first }} is not on any trip, so removing them affects no amounts.</p>
                <button type="submit" class="btn btn-danger-soft"><x-ui.icon name="trash-2" :size="16" />Remove {{ $first }}</button>
            </form>
        @endif
    </x-ui.dialog>
@endif
