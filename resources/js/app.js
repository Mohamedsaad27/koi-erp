import Alpine from 'alpinejs';

// Alpine.js is UX enhancement only; the server stays authoritative.
window.Alpine = Alpine;

const SIDEBAR_KEY = 'koi.sidebar.collapsed';

function readCollapsed() {
    try {
        return window.localStorage.getItem(SIDEBAR_KEY) === '1';
    } catch {
        return false;
    }
}

/**
 * Application shell (docs/DESIGN.md §5): collapsible sidebar on desktop (>=1024px),
 * overlay drawer below 1024px with backdrop, Escape and focus management.
 */
Alpine.data('shell', () => ({
    collapsed: readCollapsed(),
    drawerOpen: false,

    toggleCollapsed() {
        this.collapsed = !this.collapsed;
        try {
            window.localStorage.setItem(SIDEBAR_KEY, this.collapsed ? '1' : '0');
        } catch {
            // Preference is a convenience only.
        }
    },

    openDrawer() {
        this.drawerOpen = true;
        this.$nextTick(() => this.$refs.drawerClose?.focus());
    },

    closeDrawer() {
        if (!this.drawerOpen) {
            return;
        }
        this.drawerOpen = false;
        this.$nextTick(() => this.$refs.drawerToggle?.focus());
    },
}));

/**
 * Collapsible sidebar group. The group holding the current page always starts
 * open; other groups remember the viewer's last choice (convenience only).
 */
Alpine.data('navGroup', (key, active = false) => ({
    open: active,

    init() {
        if (active) {
            return;
        }
        try {
            this.open = window.localStorage.getItem(`koi.nav.${key}`) === '1';
        } catch {
            // Remembered state is optional.
        }
    },

    toggle() {
        this.open = !this.open;
        try {
            window.localStorage.setItem(`koi.nav.${key}`, this.open ? '1' : '0');
        } catch {
            // Remembered state is optional.
        }
    },
}));

/** Dropdown menu: toggles, closes on outside click and Escape, returns focus. */
Alpine.data('dropdown', () => ({
    open: false,

    toggle() {
        this.open = !this.open;
        if (this.open) {
            this.$nextTick(() => this.$refs.menu?.querySelector('a, button')?.focus());
        }
    },

    close(focusTrigger = true) {
        if (!this.open) {
            return;
        }
        this.open = false;
        if (focusTrigger) {
            this.$refs.trigger?.focus();
        }
    },
}));

/**
 * Invoice line editor for purchase and sale invoices (DESIGN.md §7.4). Rows and the total are a preview
 * only; the server recomputes every amount. Amounts are handled as integer
 * piastres parsed from the typed text, never as floating-point money.
 */
function toPiastres(text) {
    const match = /^(\d{1,14})(?:\.(\d{1,2}))?$/.exec(String(text ?? '').trim());

    if (!match) {
        return null;
    }

    return BigInt(match[1]) * 100n + BigInt((match[2] ?? '').padEnd(2, '0'));
}

function formatPiastres(value) {
    const negative = value < 0n;
    const absolute = negative ? -value : value;
    const whole = (absolute / 100n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    const fraction = (absolute % 100n).toString().padStart(2, '0');

    return `${negative ? '-' : ''}${whole}.${fraction}`;
}

const PICKER_LIMIT = 30;

function newLine() {
    return { sku: '', quantity: '', unit_price: '', discount: '', open: false, active: -1, position: '' };
}

Alpine.data('documentLines', (initialRows = [], skuOptions = [], unknownSkuText = '') => ({
    rows: initialRows.length > 0 ? initialRows.map((row) => ({ ...row, open: false, active: -1, position: '' })) : [newLine()],

    unknownSkuText,

    // Searchable SKU picker: every typed word must appear in the code, name or barcode.
    options: skuOptions.map((option) => ({
        ...option,
        haystack: [option.sku, option.name, option.barcode ?? ''].join(' ').toLowerCase(),
    })),

    matches(row) {
        const terms = String(row.sku ?? '').trim().toLowerCase().split(/\s+/).filter(Boolean);

        if (terms.length === 0) {
            return this.options.slice(0, PICKER_LIMIT);
        }

        return this.options.filter((option) => terms.every((term) => option.haystack.includes(term))).slice(0, PICKER_LIMIT);
    },

    selectedName(row) {
        const sku = String(row.sku ?? '').trim().toUpperCase();

        return this.options.find((option) => option.sku === sku)?.name ?? null;
    },

    // The list is fixed-positioned under the input so the table's scroll box cannot clip it.
    openPicker(row, input) {
        const rect = input.getBoundingClientRect();
        const width = Math.max(rect.width, 320);
        const right = Math.max(8, window.innerWidth - rect.right);

        row.position = `top: ${rect.bottom + 4}px; right: ${right}px; width: ${width}px;`;
        row.open = true;
        row.active = this.matches(row).length > 0 ? 0 : -1;
    },

    closePicker(row) {
        row.open = false;
        row.active = -1;
    },

    closeAllPickers() {
        this.rows.forEach((row) => this.closePicker(row));
    },

    movePicker(row, step, input) {
        if (!row.open) {
            this.openPicker(row, input);

            return;
        }

        const count = this.matches(row).length;

        if (count > 0) {
            row.active = (row.active + step + count) % count;
        }
    },

    // Enter picks the highlighted item instead of submitting the form.
    pickActive(row, event) {
        if (row.open && row.active >= 0) {
            event.preventDefault();
            this.choose(row, this.matches(row)[row.active]);
        }
    },

    choose(row, option) {
        if (!option) {
            return;
        }

        row.sku = option.sku;

        // Sale form: the catalog price is the default, never overwriting a typed price.
        if (option.price && String(row.unit_price ?? '').trim() === '') {
            row.unit_price = option.price;
        }

        if (row.errors) {
            delete row.errors.sku;
        }

        this.closePicker(row);
    },

    addRow() {
        this.rows.push(newLine());
        this.$nextTick(() => {
            const inputs = this.$root.querySelectorAll('[data-line-sku]');
            inputs[inputs.length - 1]?.focus();
        });
    },

    removeRow(index) {
        this.rows.splice(index, 1);

        if (this.rows.length === 0) {
            this.addRow();
        }
    },

    lineTotal(row) {
        const price = toPiastres(row.unit_price);
        const quantity = /^\d{1,7}$/.test(String(row.quantity ?? '').trim()) ? BigInt(String(row.quantity).trim()) : null;
        const discount = String(row.discount ?? '').trim() === '' ? 0n : toPiastres(row.discount);

        if (price === null || quantity === null || discount === null) {
            return null;
        }

        return price * quantity - discount;
    },

    formatLine(row) {
        const total = this.lineTotal(row);

        return total === null ? '—' : formatPiastres(total);
    },

    get grandTotal() {
        return formatPiastres(this.linesPiastres());
    },

    // COD order: the shipping charge typed in the form (display only).
    shippingFee: '',

    linesPiastres() {
        return this.rows.reduce((sum, row) => sum + (this.lineTotal(row) ?? 0n), 0n);
    },

    formatAmount(text) {
        const value = String(text ?? '').trim() === '' ? 0n : toPiastres(text);

        return value === null ? '—' : formatPiastres(value);
    },

    grandTotalWith(extra) {
        const value = String(extra ?? '').trim() === '' ? 0n : toPiastres(extra);

        return value === null ? '—' : formatPiastres(this.linesPiastres() + value);
    },
}));

// Prevent double submission of any form marked with data-submit-once; forms with
// data-confirm ask first (native dialog: keyboard accessible, Cancel is the default).
document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    if (form.dataset.confirm && form.dataset.submitting !== 'true' && !window.confirm(form.dataset.confirm)) {
        event.preventDefault();

        return;
    }

    if (!form.hasAttribute('data-submit-once')) {
        return;
    }

    if (form.dataset.submitting === 'true') {
        event.preventDefault();

        return;
    }

    form.dataset.submitting = 'true';
    form.querySelectorAll('button[type="submit"]').forEach((button) => {
        button.disabled = true;
    });
});

// On a failed submit, move focus to the first invalid field (DESIGN.md §7.3).
document.addEventListener('DOMContentLoaded', () => {
    document.querySelector('[aria-invalid="true"]')?.focus();
});

Alpine.start();
