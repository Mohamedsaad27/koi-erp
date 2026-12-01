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

// Prevent double submission of any form marked with data-submit-once.
document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-submit-once')) {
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
