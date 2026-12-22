import { allocate, format, toInput, toMinor } from './money';

/**
 * Add / edit expense. Shows what every person will owe while the form is being
 * filled in, so a wrong split is caught before it is saved.
 */
export default (config) => ({
    amount: config.amount ?? '',
    currency: config.currency ?? 'INR',
    original: config.original ?? '',
    rate: config.rate ? String(parseFloat(config.rate)) : '',
    type: config.type ?? 'equal',

    init() {
        ['currency', 'original', 'rate'].forEach((field) => this.$watch(field, () => this.convert()));
    },

    /** Paid abroad: the rupee amount follows the foreign amount and the rate. */
    convert() {
        if (this.currency === 'INR') {
            return;
        }

        const paise = Math.round(toMinor(this.original) * (parseFloat(this.rate) || 0));
        this.amount = paise > 0 ? toInput(paise) : '';
    },

    get conversion() {
        const rate = parseFloat(this.rate);

        if (this.currency === 'INR' || !(toMinor(this.original) > 0) || !(rate > 0)) {
            return 'Shares and balances are kept in rupees.';
        }

        return `${toInput(toMinor(this.original))} ${this.currency} × ₹${rate} = ${format(toMinor(this.amount))}. Shares and balances are kept in rupees.`;
    },
    carGroup: config.carGroup ?? '',
    people: config.people, // { id, name, included, custom, percent }
    cars: config.cars, // { id, name, members: [id] }

    get total() {
        return Math.max(0, toMinor(this.amount));
    },

    get included() {
        return this.people.filter((person) => person.included);
    },

    inCar(person) {
        return (this.cars.find((car) => String(car.id) === String(this.carGroup))?.members ?? []).includes(person.id);
    },

    /** Paise per person for the chosen split. */
    get shares() {
        if (this.type === 'custom') {
            return Object.fromEntries(this.people.map((p) => [p.id, toMinor(p.custom)]));
        }

        const weights = this.people.map((p) => {
            if (this.type === 'percentage') return toMinor(p.percent);
            if (this.type === 'per_car') return this.inCar(p) ? 1 : 0;

            return p.included ? 1 : 0;
        });
        const parts = allocate(this.total, weights);

        // While percentages do not reach 100 yet, show each person's plain share
        if (this.type === 'percentage' && this.percentTotal !== 10000) {
            return Object.fromEntries(this.people.map((p) => [p.id, Math.round((this.total * toMinor(p.percent)) / 10000)]));
        }

        return Object.fromEntries(this.people.map((p, i) => [p.id, parts[i]]));
    },

    get customTotal() {
        return this.people.reduce((sum, p) => sum + toMinor(p.custom), 0);
    },

    get percentTotal() {
        return this.people.reduce((sum, p) => sum + toMinor(p.percent), 0);
    },

    share(person) {
        return format(this.shares[person.id] ?? 0);
    },

    get allIncluded() {
        return this.people.every((p) => p.included);
    },

    toggleAll() {
        const next = !this.allIncluded;
        this.people.forEach((p) => {
            p.included = next;
        });
    },

    /** The line under the split: what is still missing, or that it adds up. */
    get status() {
        if (this.type === 'equal') {
            const count = this.included.length;

            return count === 0
                ? { ok: false, text: 'Choose at least one person.' }
                : { ok: true, text: `Split between ${count} ${count === 1 ? 'person' : 'people'}` };
        }

        if (this.type === 'custom') {
            const left = this.total - this.customTotal;

            if (left === 0) return { ok: this.total > 0, text: 'Adds up to the full amount' };

            return { ok: false, text: left > 0 ? `${format(left)} left to assign` : `${format(-left)} too much` };
        }

        if (this.type === 'percentage') {
            const left = 10000 - this.percentTotal;
            const percent = (value) => `${parseFloat((value / 100).toFixed(2))}%`;

            if (left === 0) return { ok: true, text: 'Adds up to 100%' };

            return { ok: false, text: left > 0 ? `${percent(left)} left to assign` : `${percent(-left)} too much` };
        }

        return { ok: true, text: '' };
    },

    /** Start amounts or percentages off from an even split. */
    fillEvenly() {
        const key = this.type === 'custom' ? 'custom' : 'percent';
        const parts = allocate(this.type === 'custom' ? this.total : 10000, this.people.map(() => 1));
        this.people.forEach((person, index) => {
            person[key] = toInput(parts[index]);
        });
    },

    get canSubmit() {
        if (this.type === 'per_car') return this.cars.length > 0;

        return this.type === 'personal' || this.status.ok;
    },
});
