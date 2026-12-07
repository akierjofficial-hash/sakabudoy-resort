import Alpine from 'alpinejs';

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
Alpine.start();
