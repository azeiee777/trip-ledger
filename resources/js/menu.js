/** Dropdown menu: arrow keys move, Esc closes and returns focus to the button. */
export default () => ({
    open: false,

    items() {
        return [...this.$refs.panel.querySelectorAll('a, button')].filter((el) => !el.disabled);
    },

    toggle() {
        this.open = !this.open;

        if (this.open) {
            this.$nextTick(() => this.keepOnScreen());
        }
    },

    close(refocus = false) {
        if (this.open && refocus) {
            this.$refs.trigger.querySelector('button, a')?.focus();
        }
        this.open = false;
    },

    move(step) {
        if (!this.open) {
            this.toggle();
        }

        this.$nextTick(() => {
            const items = this.items();
            const index = items.indexOf(document.activeElement);
            items[(index + step + items.length) % items.length]?.focus();
        });
    },

    /** Open upwards when there is no room below (last rows of a table). */
    keepOnScreen() {
        const panel = this.$refs.panel;
        panel.style.top = '';
        panel.style.bottom = '';

        if (panel.getBoundingClientRect().bottom > window.innerHeight - 72) {
            panel.style.top = 'auto';
            panel.style.bottom = 'calc(100% + 4px)';
        }
    },
});
