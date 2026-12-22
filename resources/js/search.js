// Quick search: Ctrl+K / ⌘K or "/" opens it from anywhere.
import { openDialog } from './ui';

export default (endpoint) => ({
    q: '',
    results: [],
    active: 0,
    loading: false,
    searched: false,
    controller: null,

    init() {
        window.addEventListener('keydown', (event) => {
            const typing = event.target.closest('input, textarea, select, [contenteditable]');

            if (((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') || (event.key === '/' && !typing)) {
                event.preventDefault();
                this.open();
            }
        });

        this.$el.addEventListener('close', () => {
            this.q = '';
            this.results = [];
            this.searched = false;
        });
    },

    open() {
        openDialog(this.$el.id);
        this.$nextTick(() => this.$refs.input.focus());
    },

    async search() {
        const q = this.q.trim();
        this.controller?.abort();

        if (q.length < 2) {
            this.results = [];
            this.searched = false;
            return;
        }

        this.controller = new AbortController();
        this.loading = true;

        try {
            const response = await fetch(`${endpoint}?q=${encodeURIComponent(q)}`, {
                headers: { Accept: 'application/json' },
                signal: this.controller.signal,
            });
            this.results = response.ok ? (await response.json()).results : [];
            this.active = 0;
            this.searched = true;
        } catch (error) {
            if (error.name !== 'AbortError') {
                this.results = [];
            }
        } finally {
            this.loading = false;
        }
    },

    move(step) {
        if (this.results.length) {
            this.active = (this.active + step + this.results.length) % this.results.length;
            this.$nextTick(() => this.$el.querySelector(`[data-index="${this.active}"]`)?.scrollIntoView({ block: 'nearest' }));
        }
    },

    go() {
        const hit = this.results[this.active];

        if (hit) {
            window.location.href = hit.url;
        }
    },

    startsGroup(index) {
        return index === 0 || this.results[index - 1].group !== this.results[index].group;
    },
});
