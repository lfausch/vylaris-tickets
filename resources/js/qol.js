// Komfort-Funktionen ohne eigene Alpine-Komponente: Rückgängig-Hinweise und Entwurfs-Speicher für Formulare.

const SECONDS = 7;

/** Formulare mit data-undo="Text" löschen erst nach einer Frist; bis dahin kann man «Rückgängig» tippen. */
export function initUndo() {
    const pending = new Set();
    let host = null;

    const ensureHost = () => {
        if (host) return host;
        host = document.createElement('div');
        host.className = 'toasts';
        host.setAttribute('aria-live', 'polite');
        document.body.appendChild(host);
        return host;
    };

    const hide = (el) => { el.style.setProperty('display', 'none', 'important'); };
    const show = (el) => { el.style.removeProperty('display'); };

    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.undo || form.dataset.undoDone) return;
        e.preventDefault();

        const scope = form.closest('[data-undo-scope]') || form.parentElement || form;
        const entry = { form, scope, timer: null, toast: null };
        pending.add(entry);
        hide(scope);

        const toast = document.createElement('div');
        toast.className = 'toast';
        toast.setAttribute('role', 'status');
        toast.innerHTML = '<span class="min-w-0 flex-1 leading-snug"></span><button type="button" class="btn btn-ghost btn-sm shrink-0">Rückgängig</button>';
        toast.firstChild.textContent = form.dataset.undo + '.';
        entry.toast = toast;
        ensureHost().appendChild(toast);
        toast.querySelector('button').focus({ preventScroll: true });

        const finish = () => { pending.delete(entry); toast.remove(); };

        toast.querySelector('button').addEventListener('click', () => {
            clearTimeout(entry.timer);
            show(scope);
            finish();
        });

        entry.timer = setTimeout(() => {
            form.dataset.undoDone = '1';
            pending.delete(entry);
            form.requestSubmit ? form.requestSubmit() : form.submit();
        }, SECONDS * 1000);
    });

    // Verlässt jemand die Seite, bevor die Frist um ist, wird das Löschen trotzdem ausgeführt (die Absicht war klar).
    const flush = () => {
        pending.forEach((entry) => {
            if (entry.form.dataset.undoDone) return;
            entry.form.dataset.undoDone = '1';
            try {
                fetch(entry.form.action, { method: 'POST', body: new FormData(entry.form), keepalive: true, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            } catch (err) { /* nichts zu tun */ }
        });
        pending.clear();
    };
    window.addEventListener('pagehide', flush);
}

/** Formulare mit data-draft="name" merken ihre Eingaben im Browser und stellen sie nach einem Absturz oder Neuladen wieder her. */
export function initDrafts() {
    const MAX_AGE = 7 * 24 * 3600 * 1000;
    const skip = (el) => !el.name || el.name.startsWith('_') || /pass/i.test(el.name) || ['file', 'password', 'submit', 'button', 'reset', 'image', 'hidden'].includes(el.type);

    document.querySelectorAll('form[data-draft]').forEach((form) => {
        const key = 'vt-draft:' + location.pathname + ':' + form.dataset.draft;
        const fields = () => [...form.elements].filter((el) => !skip(el));
        const read = () => {
            const seen = {};
            const out = {};
            fields().forEach((el) => {
                const i = (seen[el.name] = (seen[el.name] ?? -1) + 1);
                out[el.name + '#' + i] = el.type === 'checkbox' || el.type === 'radio' ? el.checked : el.value;
            });
            return out;
        };
        const store = (d) => { try { localStorage.setItem(key, JSON.stringify({ t: Date.now(), v: d })); } catch (e) { /* Speicher gesperrt */ } };
        const clear = () => { try { localStorage.removeItem(key); } catch (e) { /* egal */ } };

        // Nach einem Validierungsfehler liefert der Server die Eingaben selbst zurück.
        const hasServerErrors = !!form.querySelector('.field-error, [aria-invalid="true"]');
        let saved = null;
        try { saved = JSON.parse(localStorage.getItem(key) || 'null'); } catch (e) { saved = null; }

        if (saved && Date.now() - saved.t < MAX_AGE && !hasServerErrors) {
            const now = read();
            const changed = Object.keys(saved.v).some((k) => k in now && now[k] !== saved.v[k]);
            if (changed) {
                const seen = {};
                fields().forEach((el) => {
                    const i = (seen[el.name] = (seen[el.name] ?? -1) + 1);
                    const k = el.name + '#' + i;
                    if (!(k in saved.v)) return;
                    if (el.type === 'checkbox' || el.type === 'radio') el.checked = !!saved.v[k]; else el.value = saved.v[k];
                    el.dispatchEvent(new Event('input', { bubbles: true }));
                    el.dispatchEvent(new Event('change', { bubbles: true }));
                });
                const bar = document.createElement('div');
                bar.className = 'mb-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900';
                bar.setAttribute('role', 'status');
                const when = new Date(saved.t).toLocaleString('de-CH', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' });
                bar.innerHTML = '<span></span><button type="button" class="btn btn-secondary btn-sm">Entwurf verwerfen</button>';
                bar.firstChild.textContent = 'Dein Entwurf vom ' + when + ' wurde wiederhergestellt.';
                bar.querySelector('button').addEventListener('click', () => { clear(); location.reload(); });
                form.prepend(bar);
            }
        }

        let t = null;
        const queue = () => { clearTimeout(t); t = setTimeout(() => store(read()), 500); };
        form.addEventListener('input', queue);
        form.addEventListener('change', queue);
        form.addEventListener('submit', (e) => { clearTimeout(t); if (!e.defaultPrevented) clear(); });
    });
}
