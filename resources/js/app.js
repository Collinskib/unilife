

import Alpine from 'alpinejs';

window.Alpine = Alpine;

// Multi-step form wizard — used by register and the post-OAuth onboarding.
// Validates the current step's controls before advancing; server-side
// validation failures re-open the correct step via the init argument.
Alpine.data('formWizard', (initStep, total, titles) => ({
    step: initStep || 1,
    total,
    titles,
    currentStepEl() { return this.$root.querySelectorAll('form > div[x-show]')[this.step - 1]; },
    next() {
        const el = this.currentStepEl();
        const bad = el ? [...el.querySelectorAll('input, select')].find(c => !c.checkValidity()) : null;
        if (bad) { bad.reportValidity(); return; }
        if (this.step < this.total) { this.step++; this.focusFirst(); }
    },
    prev() { if (this.step > 1) { this.step--; this.focusFirst(); } },
    // Chromium (at least on Linux/X11) opens the native <select> popup on
    // mousedown and dismisses it on mouseup, so an ordinary click flashes the
    // list shut. Suppress the press-to-open and reopen on click via
    // showPicker() instead; browsers without showPicker keep native behavior.
    guardSelectPress(e) {
        const el = e.target;
        if (el instanceof HTMLSelectElement && typeof el.showPicker === 'function') {
            e.preventDefault();
        }
    },
    openSelect(e) {
        const el = e.target;
        if (!(el instanceof HTMLSelectElement) || typeof el.showPicker !== 'function') { return; }
        el.focus({ preventScroll: true });
        try { el.showPicker(); } catch { /* already open or transient activation missing */ }
    },
    focusFirst() {
        this.$nextTick(() => {
            const step = this.currentStepEl();
            if (!step) { return; }
            // Skip <select>: Firefox opens its dropdown on programmatic focus,
            // which then dismisses instantly and makes the field unusable.
            const target = step.querySelector('input:not([type="hidden"]):not([disabled]), textarea:not([disabled])')
                || (step.hasAttribute('tabindex') ? step : null);
            target?.focus();
        });
    },
}));

Alpine.start();
