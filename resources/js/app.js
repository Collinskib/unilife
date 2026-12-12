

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


Alpine.data('imageUploader', (config = {}) => ({
    max: config.max || 5,
    items: (config.existing || []).map((item, index) => ({
        id: item.key || `existing-${index}`,
        key: item.key || `existing:${index}`,
        path: item.path,
        url: item.url,
        kind: 'existing',
        file: null,
        cover: Boolean(item.cover),
    })),
    dragging: false,
    message: '',
    uid: 0,
    init() {
        this.ensureCover();
    },
    browse() {
        this.$refs.input.click();
    },
    inputChanged(event) {
        this.addFiles(event.target.files);
    },
    dropped(event) {
        this.dragging = false;
        this.addFiles(event.dataTransfer.files);
    },
    addFiles(fileList) {
        const incoming = [...(fileList || [])].filter((file) => file.type.startsWith('image/'));
        const available = this.max - this.items.length;

        this.message = '';
        if (!incoming.length) {
            return;
        }
        if (available <= 0) {
            this.message = `You can upload up to ${this.max} images.`;
            return;
        }
        if (incoming.length > available) {
            this.message = `Only the first ${available} image${available === 1 ? '' : 's'} were added (max ${this.max}).`;
        }

        incoming.slice(0, available).forEach((file) => {
            this.items.push({
                id: `new-file-${++this.uid}`,
                key: 'new:0',
                path: null,
                url: URL.createObjectURL(file),
                kind: 'new',
                file,
                cover: false,
            });
        });
        this.syncInput();
        this.ensureCover();
    },
    remove(item) {
        const index = this.items.indexOf(item);
        if (index === -1) {
            return;
        }
        if (item.kind === 'new' && item.url) {
            URL.revokeObjectURL(item.url);
        }
        this.items.splice(index, 1);
        this.syncInput();
        this.ensureCover();
    },
    makeCover(item) {
        this.items.forEach((entry) => { entry.cover = entry === item; });
    },
    ensureCover() {
        if (!this.items.length) {
            return;
        }
        if (!this.items.some((item) => item.cover)) {
            this.items[0].cover = true;
        }
    },
    syncInput() {
        const dt = new DataTransfer();
        const uploads = this.items.filter((item) => item.kind === 'new' && item.file);
        uploads.forEach((item, index) => {
            item.key = `new:${index}`;
            dt.items.add(item.file);
        });
        this.$refs.input.files = dt.files;
    },
    coverKeyValue() {
        return this.items.find((item) => item.cover)?.key || '';
    },
}));


Alpine.data('coverVideoUploader', (config = {}) => ({
    url: config.existing || null,
    duration: '',
    removed: false,
    message: '',
    objectUrl: null,
    browse() {
        this.$refs.input.click();
    },
    changed(event) {
        const file = event.target.files?.[0];
        if (!file) {
            return;
        }
        this.message = '';
        if (!file.type.startsWith('video/')) {
            this.message = 'Choose a video file.';
            event.target.value = '';
            return;
        }
        if (file.size > 20 * 1024 * 1024) {
            this.message = 'Keep the video under 20MB.';
            event.target.value = '';
            return;
        }

        const previewUrl = URL.createObjectURL(file);
        const probe = document.createElement('video');
        probe.preload = 'metadata';
        probe.onloadedmetadata = () => {
            const seconds = probe.duration || 0;
            if (seconds > 10.5) {
                URL.revokeObjectURL(previewUrl);
                this.message = 'Cover videos must be 10 seconds or shorter.';
                event.target.value = '';
                return;
            }
            this.replaceObjectUrl(previewUrl);
            this.duration = seconds ? seconds.toFixed(2) : '';
            this.removed = false;
        };
        probe.onerror = () => {
            URL.revokeObjectURL(previewUrl);
            this.message = 'Could not read that video — try MP4 or WebM.';
            event.target.value = '';
        };
        probe.src = previewUrl;
    },
    clear() {
        this.$refs.input.value = '';
        this.replaceObjectUrl(null);
        this.duration = '';
        this.removed = true;
        this.message = '';
    },
    replaceObjectUrl(next) {
        if (this.objectUrl) {
            URL.revokeObjectURL(this.objectUrl);
        }
        this.objectUrl = next && next.startsWith('blob:') ? next : null;
        this.url = next;
    },
}));


Alpine.data('cardMediaSlideshow', (slides = []) => ({
    slides,
    current: 0,
    timer: null,
    init() {
        if (slides.length < 2 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }
        this.timer = window.setInterval(() => {
            if (!document.hidden) {
                this.current = (this.current + 1) % this.slides.length;
            }
        }, 3400);
    },
}));

Alpine.data('imageCarousel', (images = []) => ({
    images,
    current: 0,
    lightboxIndex: 0,
    dragging: false,
    init() {
        const track = this.$refs.track;
        if (!track) {
            return;
        }
        track.addEventListener('scroll', () => this.syncFromScroll(), { passive: true });
        track.addEventListener('scrollsnapchange', () => this.syncFromScroll());
        track.addEventListener('pointerdown', () => { this.dragging = true; }, { passive: true });
        window.addEventListener('pointerup', () => { this.dragging = false; }, { passive: true });
        window.addEventListener('pointercancel', () => { this.dragging = false; }, { passive: true });
    },
    syncFromScroll() {
        const track = this.$refs.track;
        if (!track || !track.clientWidth) {
            return;
        }
        this.current = Math.max(0, Math.min(this.images.length - 1, Math.round(track.scrollLeft / track.clientWidth)));
    },
    go(index) {
        const track = this.$refs.track;
        if (!track) {
            return;
        }
        const target = Math.max(0, Math.min(this.images.length - 1, index));
        this.current = target;
        track.scrollTo({
            left: target * track.clientWidth,
            behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
        });
    },
    previous() {
        this.go(this.current - 1);
    },
    next() {
        this.go(this.current + 1);
    },
    openLightbox(index) {
        this.lightboxIndex = index;
        const dialog = this.$refs.lightbox;
        if (dialog && !dialog.open) {
            document.body.classList.add('overflow-hidden');
            dialog.showModal();
        }
    },
    closeLightbox() {
        if (this.$refs.lightbox?.open) {
            this.$refs.lightbox.close();
        }
    },
    lightboxClosed() {
        document.body.classList.remove('overflow-hidden');
    },
    moveLightbox(delta) {
        if (!this.images.length) {
            return;
        }
        this.lightboxIndex = (this.lightboxIndex + delta + this.images.length) % this.images.length;
    },
}));

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-uni-pop]');
    if (!button) {
        return;
    }
    button.classList.remove('uni-btn-pop');
    void button.offsetWidth;
    button.classList.add('uni-btn-pop');
});

// Soft-keyboard awareness for mobile browsers and WebViews.
// Tracks the keyboard height in --kb, flags <html> with .kb-open, and nudges
// focused inputs above the keyboard when the platform fails to (common in
// Android WebViews) — without this, bottom-of-form inputs hide underneath it.
(function () {
    const root = document.documentElement;
    const vv = window.visualViewport;

    function typingFocused() {
        const a = document.activeElement;
        return !!(a && a.matches && a.matches('input, textarea, select, [contenteditable="true"]'));
    }
    function measureKb() {
        // iOS-style: the layout viewport stays put and only the visual one
        // shrinks, so the gap is the keyboard. Android resizes-content: the
        // layout viewport itself shrinks (gap ~0) — there the viewport simply
        // being small while a field is focused means the keyboard is up.
        const gap = vv ? Math.max(0, window.innerHeight - vv.height - vv.offsetTop) : 0;
        root.style.setProperty('--kb', gap + 'px');
        const portrait = window.matchMedia('(orientation: portrait)').matches;
        const shrunk = vv && vv.height < screen.height * 0.72;
        root.classList.toggle('kb-open', gap > 100 || (typingFocused() && portrait && shrunk));
    }
    if (vv) {
        vv.addEventListener('resize', measureKb);
        vv.addEventListener('scroll', measureKb);
    }
    document.addEventListener('focusin', measureKb);
    document.addEventListener('focusout', () => setTimeout(measureKb, 100));
    measureKb();

    document.addEventListener('focusin', (event) => {
        const el = event.target instanceof Element
            ? event.target.closest('input, textarea, select, [contenteditable="true"]')
            : null;
        if (!el) { return; }
        // Wait for the keyboard animation to settle, then check whether the
        // field ends below the visible area and scroll it back into view.
        setTimeout(() => {
            if (document.activeElement !== el) { return; }
            const visibleBottom = vv ? vv.height + vv.offsetTop : window.innerHeight;
            if (el.getBoundingClientRect().bottom > visibleBottom - 12) {
                el.scrollIntoView({ block: 'center', behavior: 'smooth' });
            }
        }, 350);
    });
})();

Alpine.start();
