{{-- People: a list on the left, the chosen person on the right. Phones show one or the other. --}}
<x-app-layout :title="$person?->name ?? 'People'" :breadcrumbs="$person ? ['People' => route('people.index')] : []">
    {{-- Without a choice, phones read top to bottom: the total, the list, then what to do next --}}
    <div class="grid grid-cols-1 items-start gap-x-6 gap-y-5 lg:grid-cols-[336px_minmax(0,1fr)] lg:grid-rows-[auto_1fr] xl:grid-cols-[360px_minmax(0,1fr)]">
        <aside @class(['order-2 lg:sticky lg:top-[90px] lg:col-start-1 lg:row-span-2 lg:row-start-1', 'hidden lg:block' => $person])>
            @include('member::partials.list')
        </aside>
        @if($person)
            <div class="min-w-0 lg:col-start-2 lg:row-span-2 lg:row-start-1">@include('member::partials.person')</div>
        @else
            <div class="order-1 min-w-0 lg:col-start-2 lg:row-start-1">@include('member::partials.total')</div>
            <div class="order-3 min-w-0 lg:col-start-2 lg:row-start-2">@include('member::partials.summary')</div>
        @endif
    </div>

    <x-ui.dialog id="add-person" title="Add a person" description="Only the name is needed. Fill in the rest whenever you have it." width="sm:max-w-lg"
                 :open="request()->boolean('add') || ($errors->person->any() && old('_person') === 'new')">
        <form method="POST" action="{{ route('people.store') }}">
            @csrf
            <input type="hidden" name="_person" value="new">
            @include('member::partials.form', ['subject' => null])
        </form>
    </x-ui.dialog>
</x-app-layout>
