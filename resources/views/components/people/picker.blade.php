@props(['people', 'bag' => 'default', 'id' => 'people', 'picked' => []])
{{-- Pick known people or type new names. Submits people[] and new_people[]. --}}
@php
$bagErrors = $errors->getBag($bag);
$failed = $bagErrors->any();
$state = [
    'people' => $people->map(fn ($person) => [
        'id' => $person->id,
        'name' => $person->name,
        'note' => $person->hasAccount() ? 'Has an account' : 'Travelled before',
        'invite' => (bool) $person->email,
    ])->values(),
    'picked' => $failed ? array_map('intval', array_filter((array) old('people', []), 'is_numeric')) : array_map('intval', $picked),
    'added' => $failed ? array_values(array_filter((array) old('new_people', []), 'is_string')) : [],
];
$message = collect(['people', 'people.*', 'new_people', 'new_people.*'])->map(fn ($key) => $bagErrors->first($key))->first(fn ($text) => $text);
@endphp
<div x-data="peoplePicker({{ Js::from($state) }})" class="relative" @click.outside="open = false">
    <template x-for="person in picked" :key="person.id"><input type="hidden" name="people[]" :value="person.id"></template>
    <template x-for="name in added" :key="name"><input type="hidden" name="new_people[]" :value="name"></template>

    <div class="input !flex !h-auto min-h-[54px] cursor-text flex-wrap items-center gap-2 !p-2 focus-within:border-accent-600 focus-within:ring-4 focus-within:ring-accent-600/15" @click="$refs.search.focus()">
        <template x-for="person in picked" :key="person.id">
            <span class="toast inline-flex h-9 items-center gap-1.5 rounded-full bg-accent-50 pl-3.5 pr-1 font-medium text-accent-700">
                <span x-text="person.name"></span>
                <button type="button" class="flex h-7 w-7 items-center justify-center rounded-full transition-colors hover:bg-accent-200" @click.stop="remove('picked', person)" :aria-label="`Remove ${person.name}`"><x-ui.icon name="x" :size="14" /></button>
            </span>
        </template>
        <template x-for="name in added" :key="name">
            <span class="toast inline-flex h-9 items-center gap-1.5 rounded-full bg-success-50 pl-3.5 pr-1 font-medium text-success-700">
                <span x-text="name"></span><span class="text-xs font-normal">new</span>
                <button type="button" class="flex h-7 w-7 items-center justify-center rounded-full transition-colors hover:bg-success-200" @click.stop="remove('added', name)" :aria-label="`Remove ${name}`"><x-ui.icon name="x" :size="14" /></button>
            </span>
        </template>
        <input id="{{ $id }}" x-ref="search" type="text" x-model="query" autocomplete="off" maxlength="100"
               class="h-9 min-w-[140px] flex-1 border-0 bg-transparent px-1.5 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-0"
               role="combobox" aria-autocomplete="list" aria-controls="{{ $id }}-options" :aria-expanded="open && options > 0" :placeholder="total ? 'Add another' : 'Type a name'"
               @focus="open = true" @input="open = true; active = 0" @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)"
               @keydown.enter="commit($event)" @keydown="$event.key === ',' && ($event.preventDefault(), choose())" @keydown.backspace="backspace()" @keydown.escape="open && ($event.stopPropagation(), open = false)">
    </div>

    <div x-show="open && options > 0" x-cloak x-transition:enter="menu-enter" x-transition:enter-start="menu-from" id="{{ $id }}-options" role="listbox" aria-label="People" class="menu inset-x-0 top-[calc(100%+6px)] max-h-72 overflow-y-auto">
        <template x-for="(person, index) in matches" :key="person.id">
            <button type="button" role="option" tabindex="-1" class="menu-item" :class="index === active && 'bg-slate-100'" :aria-selected="index === active" @mouseenter="active = index" @click="choose(index)">
                <x-ui.icon name="user-round" :size="17" /><span class="flex-1 truncate" x-text="person.name"></span><span class="text-[13px] text-slate-500" x-text="person.note"></span>
            </button>
        </template>
        <button type="button" role="option" tabindex="-1" class="menu-item" x-show="canAdd" :class="active === matches.length && 'bg-slate-100'" :aria-selected="active === matches.length" @mouseenter="active = matches.length" @click="choose(matches.length)">
            <x-ui.icon name="user-plus" :size="17" class="!text-success-600" /><span class="truncate">Add “<span class="font-medium text-slate-900" x-text="query.trim()"></span>” as a new person</span>
        </button>
    </div>

    @if($message)<p class="error">{{ $message }}</p>@endif
    <label x-show="invitable > 0" x-cloak class="mt-3 flex cursor-pointer items-center gap-2.5 text-slate-700">
        <input type="checkbox" name="invite" value="1" class="checkbox" :disabled="invitable === 0" checked>
        <span>Email an invite to the <span x-text="invitable === 1 ? 'person' : `${invitable} people`"></span> with an address</span>
    </label>
</div>
