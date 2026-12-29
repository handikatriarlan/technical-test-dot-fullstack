import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
window.Chart = Chart;

Alpine.data('currencyInput', (initial = '') => ({
    raw: '',
    display: '',
    init() {
        this.sync(initial);
    },
    toDigits(value) {
        if (value === null || value === undefined || value === '') {
            return '';
        }
        const text = String(value).trim();
        const whole = /^\d+\.\d{1,2}$/.test(text) ? text.split('.')[0] : text;
        return whole.replace(/\D/g, '').replace(/^0+(?=\d)/, '');
    },
    format(digits) {
        return digits ? digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
    },
    sync(value) {
        this.raw = this.toDigits(value);
        this.display = this.format(this.raw);
    },
    onInput(event) {
        const input = event.target;
        const caret = input.selectionStart ?? input.value.length;
        const digitsBefore = input.value.slice(0, caret).replace(/\D/g, '').length;
        this.sync(input.value);
        input.value = this.display;
        this.$nextTick(() => {
            if (digitsBefore === 0) {
                input.setSelectionRange(0, 0);
                return;
            }
            let seen = 0;
            let pos = this.display.length;
            for (let i = 0; i < this.display.length; i += 1) {
                if (/\d/.test(this.display[i])) {
                    seen += 1;
                }
                if (seen === digitsBefore) {
                    pos = i + 1;
                    break;
                }
            }
            input.setSelectionRange(pos, pos);
        });
    },
}));

Alpine.data('searchableSelect', (config = {}) => ({
    open: false,
    search: '',
    value: String(config.value ?? ''),
    options: config.options ?? [],
    extraOption: config.extraOption ?? null,
    placeholder: config.placeholder ?? 'Select option',
    highlighted: 0,
    init() {
        this.$watch('search', () => {
            this.highlighted = 0;
        });
    },
    get allOptions() {
        const extra = this.extraOption;
        if (!extra || this.options.some((opt) => String(opt.value) === String(extra.value))) {
            return this.options;
        }
        return [...this.options, extra];
    },
    get filtered() {
        const query = this.search.trim().toLowerCase();
        if (!query) {
            return this.allOptions;
        }
        return this.allOptions.filter((opt) => String(opt.label).toLowerCase().includes(query));
    },
    get selectedLabel() {
        const match = this.allOptions.find((opt) => String(opt.value) === this.value);
        return match ? match.label : this.placeholder;
    },
    openMenu() {
        this.open = true;
        this.search = '';
        const index = this.allOptions.findIndex((opt) => String(opt.value) === this.value);
        this.highlighted = index >= 0 ? index : 0;
        this.$nextTick(() => this.$refs.searchInput?.focus());
    },
    close(returnFocus = false) {
        if (!this.open) {
            return;
        }
        this.open = false;
        this.search = '';
        if (returnFocus) {
            this.$nextTick(() => this.$refs.trigger?.focus());
        }
    },
    toggle() {
        this.open ? this.close(true) : this.openMenu();
    },
    choose(val) {
        this.value = String(val ?? '');
        this.close(true);
        this.$dispatch('select-change', { value: this.value });
    },
    sync(val, extra = null) {
        this.value = String(val ?? '');
        this.extraOption = extra;
    },
    move(step) {
        const total = this.filtered.length;
        if (total === 0) {
            return;
        }
        this.highlighted = (this.highlighted + step + total) % total;
        this.$nextTick(() => {
            this.$refs.list?.querySelectorAll('[role="option"]')[this.highlighted]?.scrollIntoView({ block: 'nearest' });
        });
    },
    chooseHighlighted() {
        const option = this.filtered[this.highlighted];
        if (option) {
            this.choose(option.value);
        }
    },
}));

Alpine.start();
