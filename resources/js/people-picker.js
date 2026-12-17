/**
 * Pick people by typing: known people are suggested, anybody else becomes a new
 * person. Submits people[] (IDs) and new_people[] (names).
 */
export default ({ people, picked = [], added = [] }) => ({
    people, // { id, name, note, invite }
    picked: people.filter((person) => picked.includes(person.id)),
    added, // names that do not exist yet
    query: '',
    active: 0,
    open: false,

    get needle() {
        return this.query.trim().replace(/\s+/g, ' ').toLowerCase();
    },

    get matches() {
        const left = this.people.filter((person) => !this.picked.includes(person));

        if (!this.needle) {
            return left.slice(0, 8);
        }

        // Names starting with what was typed come first
        return left
            .filter((person) => person.name.toLowerCase().includes(this.needle))
            .sort((a, b) => b.name.toLowerCase().startsWith(this.needle) - a.name.toLowerCase().startsWith(this.needle))
            .slice(0, 8);
    },

    get canAdd() {
        const taken = [...this.people.map((person) => person.name), ...this.added].map((name) => name.toLowerCase());

        return this.needle !== '' && !taken.includes(this.needle);
    },

    get options() {
        return this.matches.length + (this.canAdd ? 1 : 0);
    },

    get total() {
        return this.picked.length + this.added.length;
    },

    get invitable() {
        return this.picked.filter((person) => person.invite).length;
    },

    move(step) {
        this.open = true;
        this.active = (this.active + step + this.options) % Math.max(1, this.options);
    },

    choose(index = this.active) {
        if (index < this.matches.length) {
            this.picked.push(this.matches[index]);
        } else if (this.canAdd) {
            this.added.push(this.query.trim().replace(/\s+/g, ' ').slice(0, 100));
        } else {
            return;
        }

        this.query = '';
        this.active = 0;
        this.$refs.search.focus();
    },

    /** Enter or comma adds; with nothing typed, Enter sends the form as usual. */
    commit(event) {
        if (this.needle) {
            event.preventDefault();
            this.choose();
        }
    },

    remove(list, item) {
        this[list] = this[list].filter((entry) => entry !== item);
    },

    backspace() {
        if (this.query !== '') {
            return;
        }

        (this.added.length ? this.added : this.picked).pop();
    },
});
