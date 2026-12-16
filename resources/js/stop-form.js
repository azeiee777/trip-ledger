const blank = { id: null, name: '', place_type: 'attraction', visit_date: '', visit_time: '', address: '', notes: '', estimated_cost: '', expense_id: '' };

/** One dialog for adding and editing itinerary stops. */
export default ({ storeUrl, updateUrl, initial }) => ({
    form: { ...blank, ...(initial ?? {}) },

    get editing() {
        return this.form.id !== null && this.form.id !== '';
    },

    get action() {
        return this.editing ? updateUrl.replace('__ID__', this.form.id) : storeUrl;
    },

    load(stop = {}) {
        this.form = { ...blank, ...stop };
        // Messages from a failed save belong to the values that were just replaced
        this.$root.querySelectorAll('dialog .error').forEach((message) => message.remove());
    },
});
