// Alpine ships with Livewire; register library helpers before it starts.
document.addEventListener('alpine:init', () => {
    /**
     * Searchable select (ARIA combobox). Use with x-modelable="value" + wire:model.live.
     * options: [{ id, label, n }]; the first row ("all", count allCount) clears the value.
     */
    window.Alpine.data('combo', (options, allLabel, allCount) => ({
        options,
        value: null,
        query: '',
        open: false,
        active: -1,

        init() {
            this.query = this.labelOf(this.value);
            this.$watch('value', (v) => (this.query = this.labelOf(v)));
        },
        labelOf(id) {
            return this.options.find((o) => o.id === id)?.label ?? '';
        },
        norm(s) {
            // Arabic-aware match: unify alef / ya / ta marbuta, drop diacritics and tatweel.
            return String(s).toLowerCase().replace(/[ً-ْـ]/g, '').replace(/[أإآ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه').trim();
        },
        get results() {
            const q = this.norm(this.query);
            const all = { id: null, label: allLabel, n: allCount };
            const typed = q && q !== this.norm(this.labelOf(this.value));
            return typed ? this.options.filter((o) => this.norm(o.label).includes(q)) : [all, ...this.options];
        },
        show(typing = false) {
            this.open = true;
            this.active = typing && this.results.length ? 0 : -1;
        },
        close() {
            this.open = false;
            this.query = this.labelOf(this.value);
        },
        move(step) {
            if (!this.open) return this.show();
            const n = this.results.length;
            if (!n) return;
            this.active = (this.active + step + n) % n;
            this.$nextTick(() => document.getElementById('co-' + this.active)?.scrollIntoView({ block: 'nearest' }));
        },
        pick(i) {
            const o = this.results[i];
            if (!o) return;
            this.value = o.id;
            this.close();
        },
    }));
});
