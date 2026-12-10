// Schnellsuche (Strg/Cmd + K oder «/»): springt zu jedem Menüpunkt der Seitenleiste.
export default function palette() {
    return {
        open: false,
        q: '',
        i: 0,
        items: [],
        init() {
            window.addEventListener('keydown', (e) => {
                const typing = /^(INPUT|TEXTAREA|SELECT)$/.test(e.target.tagName) || e.target.isContentEditable;
                if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
                    e.preventDefault();
                    this.toggle();
                } else if (e.key === '/' && !typing && !this.open) {
                    e.preventDefault();
                    this.show();
                }
            });
        },
        collect() {
            const seen = new Set();
            this.items = [...document.querySelectorAll('[data-palette] a[href]')]
                .map((a) => ({ label: a.textContent.replace(/\s+/g, ' ').trim(), href: a.href, group: a.closest('[data-palette-group]')?.dataset.paletteGroup || '' }))
                .filter((x) => x.label && !seen.has(x.href) && seen.add(x.href));
        },
        show() {
            this.collect();
            this.q = '';
            this.i = 0;
            this.open = true;
            this.$nextTick(() => this.$refs.q?.focus());
        },
        toggle() { this.open ? (this.open = false) : this.show(); },
        get results() {
            const q = this.q.trim().toLowerCase();
            return q ? this.items.filter((x) => x.label.toLowerCase().includes(q) || x.group.toLowerCase().includes(q)) : this.items;
        },
        move(d) {
            const n = this.results.length;
            if (n) this.i = (this.i + d + n) % n;
        },
        go() {
            const r = this.results[this.i];
            if (r) window.location.href = r.href;
        },
    };
}
