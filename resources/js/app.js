import Alpine from 'alpinejs';

function initPageLoader() {
    const loader = document.querySelector('.page-loader');
    if (!loader?.showModal) return;

    let showTimer;
    function schedule(event) {
        clearTimeout(showTimer);
        showTimer = setTimeout(() => {
            if (!event.defaultPrevented && !loader.open) loader.showModal();
        }, 150);
    }

    function dismiss() {
        clearTimeout(showTimer);
        if (loader.open) loader.close();
    }

    function isInternalPage(url) {
        return url.origin === location.origin && url.protocol === location.protocol;
    }

    // A download or no-content response can leave the old document active without
    // a completion event. The backdrop can be dismissed without retrying a request.
    loader.addEventListener('click', dismiss);
    window.addEventListener('pagehide', dismiss);
    window.addEventListener('pageshow', event => {
        if (event.persisted) dismiss();
    });

    if (window.navigation) {
        // A real navigation has already passed the link handlers and form validation.
        window.navigation.addEventListener('navigate', event => {
            if (event.destination.sameDocument || event.downloadRequest != null ||
                !isInternalPage(new URL(event.destination.url))) return;

            schedule(event);
            event.signal.addEventListener('abort', dismiss, { once: true });
        });
        window.navigation.addEventListener('navigatesuccess', dismiss);
        window.navigation.addEventListener('navigateerror', dismiss);
        return;
    }

    // Browsers without navigation events still expose validated submits and link clicks.
    window.addEventListener('click', event => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const link = event.target.closest?.('a[href]');
        if (!link || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;

        const url = new URL(link.href);
        const samePageAnchor = url.href.includes('#') && url.pathname === location.pathname && url.search === location.search;
        if (!isInternalPage(url) || samePageAnchor) return;
        schedule(event);
    });
    window.addEventListener('submit', event => {
        const form = event.target;
        const button = event.submitter;
        const target = button?.getAttribute('formtarget') ?? form.target;
        const method = button?.getAttribute('formmethod') ?? form.method;
        const action = button?.getAttribute('formaction') ?? form.action;
        if (event.defaultPrevented || (target && target !== '_self') || method.toLowerCase() === 'dialog') return;
        if (isInternalPage(new URL(action, document.baseURI))) schedule(event);
    });
    window.addEventListener('keydown', event => {
        if (event.key === 'Escape') dismiss();
    });
}

Alpine.data('publicNavigation', () => ({
    open: false,
    scrolled: window.scrollY > 24,
    theme: 'dark',
    sections: [],
    media: null,
    handleResize: null,

    init() {
        this.media = window.matchMedia('(min-width: 1100px)');
        this.handleResize = () => {
            if (this.media.matches) this.close(false);
        };
        this.media.addEventListener('change', this.handleResize);
        this.sections = [...document.querySelectorAll('[data-header-theme]')];
        this.updateTheme();
    },

    updateTheme() {
        this.scrolled = window.scrollY > 24;
        const edge = this.$el.getBoundingClientRect().bottom + 1;
        const section = this.sections.findLast(element => {
            const { top, bottom } = element.getBoundingClientRect();
            return top <= edge && bottom > edge;
        });
        this.theme = section?.dataset.headerTheme ?? 'dark';
    },

    destroy() {
        this.media?.removeEventListener('change', this.handleResize);
    },

    show() {
        this.open = true;
        this.$nextTick(() => this.$refs.navigation.querySelector('a')?.focus());
    },

    close(restoreFocus = true) {
        this.open = false;
        if (restoreFocus) this.$refs.toggle.focus();
    },

    keepFocus(event) {
        if (!this.open) return;

        const items = this.$refs.navigation.querySelectorAll('a[href], button:not([disabled])');
        const first = this.$refs.toggle;
        const last = items[items.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last?.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    },
}));

Alpine.data('resortGallery', () => ({
    index: 0,
    photos: [],
    trigger: null,

    init() {
        this.photos = Array.from(this.$root.querySelectorAll('[data-gallery-photo]'));
    },

    get photo() {
        return this.photos[this.index];
    },

    show(event, index) {
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

        event.preventDefault();
        this.index = index;
        this.trigger = event.currentTarget;
        this.$nextTick(() => this.$refs.lightbox.showModal());
    },

    move(offset) {
        if (this.photos.length) this.index = (this.index + offset + this.photos.length) % this.photos.length;
    },

    restoreFocus() {
        this.trigger?.focus();
    },
}));

Alpine.data('bookingPreview', () => ({
    space: '',
    capacity: null,
    overCapacity: false,
    start: '',
    end: '',

    init() {
        this.$nextTick(() => this.readForm());
    },

    readForm() {
        const { bookable_space_id: space, party_size: partySize, starts_at: start, ends_at: end } = this.$refs.request.elements;
        const option = space.selectedOptions[0];
        this.space = option?.dataset.spaceName ?? '';
        this.capacity = Number(option?.dataset.capacity) || null;
        this.overCapacity = this.capacity !== null && partySize.valueAsNumber > this.capacity;
        this.start = start.value;
        this.end = end.value;
    },

    formatTime(value) {
        if (!value) return 'Choose a time';

        // Inputs already represent Philippine wall time. UTC here avoids a browser-zone shift.
        return new Intl.DateTimeFormat('en-PH', {
            dateStyle: 'medium', timeStyle: 'short', timeZone: 'UTC',
        }).format(new Date(value + 'Z'));
    },
}));
initPageLoader();
Alpine.start();
