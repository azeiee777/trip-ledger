{{-- Quick search. Opened by the search button, Ctrl+K / ⌘K or "/". --}}
<dialog id="quick-search" class="modal sm:max-w-xl" aria-label="Search" x-data="quickSearch(@js(route('search')))">
    <div class="flex items-center gap-3 border-b border-line-soft px-4">
        <x-ui.icon name="search" :size="18" class="text-slate-400" />
        <input type="search" x-ref="input" x-model="q" @input.debounce.200ms="search()" @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)" @keydown.enter.prevent="go()"
               class="h-14 min-w-0 flex-1 border-0 bg-transparent px-0 text-base text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-0"
               placeholder="Search trips, people and expenses" aria-label="Search trips, people and expenses" autocomplete="off" spellcheck="false" data-autofocus>
        <span x-show="loading" x-cloak class="animate-spin text-slate-400"><x-ui.icon name="loader-circle" :size="17" /></span>
        <button type="button" class="btn btn-ghost btn-sm -mr-2 text-slate-500" data-dialog-close>Esc</button>
    </div>
    <div class="max-h-[60vh] overflow-y-auto p-2" role="listbox" aria-label="Results">
        <template x-for="(hit, index) in results" :key="hit.url + index">
            <div>
                <p x-show="startsGroup(index)" class="px-3 pb-1 pt-3 text-xs font-medium text-slate-500" x-text="hit.group"></p>
                <a :href="hit.url" :data-index="index" role="option" :aria-selected="index === active" @mousemove="active = index"
                   class="flex items-center gap-3 rounded-[12px] px-3 py-2.5" :class="index === active ? 'bg-accent-50' : ''">
                    <span class="tile size-9 shrink-0">
                        <template x-if="hit.icon === 'map'"><x-ui.icon name="map" :size="16" /></template>
                        <template x-if="hit.icon === 'user-round'"><x-ui.icon name="user-round" :size="16" /></template>
                        <template x-if="hit.icon === 'receipt-text'"><x-ui.icon name="receipt-text" :size="16" /></template>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate font-medium text-slate-900" x-text="hit.title"></span>
                        <span class="block truncate text-[13px] text-slate-500" x-text="hit.subtitle"></span>
                    </span>
                    <span x-show="index === active" class="text-slate-400"><x-ui.icon name="arrow-right" :size="16" /></span>
                </a>
            </div>
        </template>
        <p x-show="searched && ! loading && results.length === 0" x-cloak class="px-3 py-8 text-center text-slate-500">Nothing matches “<span x-text="q.trim()"></span>”.</p>
        <p x-show="! searched && ! loading" class="px-3 py-6 text-center text-[13px] text-slate-500">Type at least two letters. Use <kbd class="rounded border border-line px-1">↑</kbd> <kbd class="rounded border border-line px-1">↓</kbd> and <kbd class="rounded border border-line px-1">Enter</kbd> to open a result.</p>
    </div>
</dialog>
