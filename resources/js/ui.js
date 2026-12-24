// Gemeinsame Bedienbausteine für die ganze Oberfläche. Alles hier arbeitet mit tatsächlichen Zuständen
// (Formular wird gesendet, Seite wird geladen, Verbindung fällt weg); es wird nichts simuliert.
// Dokumentation: docs/UI.md

const SVG = (body) => `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${body}</svg>`;
const ICON = {
    check: SVG('<path d="M5 12.5l4.5 4.5L19 7.5"/>'),
    x: SVG('<path d="M6 6l12 12M18 6L6 18"/>'),
    alert: SVG('<path d="M12 3 2 20h20z"/><path d="M12 10v4M12 17h.01"/>'),
    info: SVG('<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>'),
    eye: SVG('<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>'),
    eyeOff: SVG('<path d="M3 3l18 18M10.6 5.1A10 10 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.2 4.2M6.6 6.6A17 17 0 0 0 2 12s3.5 7 10 7a10 10 0 0 0 4.1-.9"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>'),
    up: SVG('<path d="M12 19V5M6 11l6-6 6 6"/>'),
};

const TONE = { success: 'text-emerald-600', error: 'text-red-600', warning: 'text-amber-600', info: 'text-slate-500' };
const ICON_FOR = { success: 'check', error: 'x', warning: 'alert', info: 'info' };
const MOD = /Mac|iPhone|iPad/.test(navigator.platform || '') ? '⌘' : 'Strg';

/* ---------- Hinweise (Toasts) ---------- */

function toastHost() {
    let host = document.querySelector('.toasts');
    if (!host) {
        host = document.createElement('div');
        host.className = 'toasts';
        host.setAttribute('aria-live', 'polite');
        document.body.appendChild(host);
    }
    return host;
}

/** Zeigt einen Hinweis. type: success | error | warning | info. Fehler bleiben stehen, alles andere verschwindet nach 6 s. */
export function toast(type, text, { action, onAction, duration } = {}) {
    const el = document.createElement('div');
    el.className = 'toast';
    el.setAttribute('role', type === 'error' ? 'alert' : 'status');
    el.innerHTML = `<span class="mt-0.5 shrink-0 ${TONE[type] || TONE.info}">${ICON[ICON_FOR[type] || 'info']}</span><span class="min-w-0 flex-1 leading-snug"></span>`;
    el.children[1].textContent = text;
    if (action) {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'btn btn-ghost btn-sm shrink-0';
        b.textContent = action;
        b.addEventListener('click', () => { onAction?.(); el.remove(); });
        el.appendChild(b);
    }
    const close = document.createElement('button');
    close.type = 'button';
    close.className = '-mr-1 -mt-0.5 shrink-0 rounded-md p-1 text-slate-400 hover:text-slate-700';
    close.setAttribute('aria-label', 'Schliessen');
    close.innerHTML = ICON.x;
    close.addEventListener('click', () => el.remove());
    el.appendChild(close);
    toastHost().appendChild(el);
    const ms = duration ?? (type === 'error' ? 0 : 6000);
    if (ms) setTimeout(() => el.remove(), ms);
    return el;
}

/* ---------- Bestätigungsdialog ---------- */

let confirmDialog = null;

function buildConfirm() {
    const d = document.createElement('dialog');
    d.className = 'dialog';
    d.setAttribute('aria-labelledby', 'vt-confirm-title');
    d.innerHTML = `<form method="dialog" class="p-5 sm:p-6">
        <h2 id="vt-confirm-title" class="text-base font-semibold"></h2>
        <p class="mt-2 text-sm text-slate-600" data-confirm-text></p>
        <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <button type="button" value="cancel" class="btn btn-secondary" data-cancel>Abbrechen</button>
            <button type="submit" value="ok" class="btn btn-primary" data-ok></button>
        </div></form>`;
    document.body.appendChild(d);
    d.querySelector('[data-cancel]').addEventListener('click', () => d.close('cancel'));
    return d;
}

/** Fragt nach. Gibt ein Promise<boolean> zurück. Escape, Klick daneben und «Abbrechen» ergeben false. */
export function ask({ title = 'Bist du sicher?', text = '', label = 'Bestätigen', danger = false } = {}) {
    confirmDialog ||= buildConfirm();
    const d = confirmDialog;
    d.querySelector('#vt-confirm-title').textContent = title;
    d.querySelector('[data-confirm-text]').textContent = text;
    const ok = d.querySelector('[data-ok]');
    ok.textContent = label;
    ok.className = 'btn ' + (danger ? 'btn-danger-solid' : 'btn-primary');
    return new Promise((resolve) => {
        const done = () => { d.removeEventListener('close', done); resolve(d.returnValue === 'ok'); };
        d.returnValue = 'cancel';
        d.addEventListener('close', done);
        d.showModal();
        // Bei zerstörenden Aktionen liegt der Fokus zuerst auf «Abbrechen».
        (danger ? d.querySelector('[data-cancel]') : ok).focus();
    });
}

function initConfirm() {
    document.addEventListener('click', (e) => {
        if (confirmDialog?.open && e.target === confirmDialog) confirmDialog.close('cancel'); // Klick auf den Hintergrund
    });

    // Capture: läuft vor allen anderen Submit-Handlern (Rückgängig-Frist, Button-Sperre).
    document.addEventListener('submit', async (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement) || form.dataset.confirmed) return;
        const src = e.submitter?.dataset.confirm ? e.submitter : form.dataset.confirm ? form : null;
        if (!src) return;
        e.preventDefault();
        e.stopImmediatePropagation();
        // Zerstörend ist, was per DELETE läuft oder ein rot markierter Knopf auslöst.
        const method = (form.querySelector('input[name=_method]')?.value || form.method || '').toUpperCase();
        const danger = method === 'DELETE' || src.dataset.confirmTone === 'danger' || !!(e.submitter?.matches('.btn-danger, .btn-danger-solid, [class*="text-red"]') || form.querySelector('.btn-danger, .btn-danger-solid, button[class*="text-red"]'));
        const label = src.dataset.confirmLabel || (e.submitter?.textContent || '').replace(/\s+/g, ' ').trim() || 'Bestätigen';
        const yes = await ask({ title: src.dataset.confirmTitle || 'Bitte bestätigen', text: src.dataset.confirm, label, danger: danger && src.dataset.confirmTone !== 'neutral' });
        if (!yes) return;
        form.dataset.confirmed = '1';
        form.requestSubmit(e.submitter || undefined);
        setTimeout(() => delete form.dataset.confirmed, 0);
    }, true);
}

/* ---------- Senden: Button-Sperre und Navigationsanzeige ---------- */

let barTimer = null;

function progressBar() {
    let bar = document.getElementById('vt-progress');
    if (!bar) {
        bar = document.createElement('div');
        bar.id = 'vt-progress';
        bar.setAttribute('role', 'progressbar');
        bar.setAttribute('aria-label', 'Seite wird geladen');
        bar.innerHTML = '<span></span>';
        document.body.appendChild(bar);
    }
    return bar;
}

/** Zeigt erst nach 200 ms einen unbestimmten Balken: kurze Ladezeiten bleiben ruhig. Wir kennen den echten Fortschritt nicht, also keine Prozentzahl. */
function startProgress() {
    clearTimeout(barTimer);
    barTimer = setTimeout(() => { progressBar().dataset.on = '1'; document.documentElement.setAttribute('aria-busy', 'true'); }, 200);
}

function stopProgress() {
    clearTimeout(barTimer);
    const bar = document.getElementById('vt-progress');
    if (bar) delete bar.dataset.on;
    document.documentElement.removeAttribute('aria-busy');
}

function initSubmit() {
    const locked = new Map();

    const unlock = (form) => {
        const entry = locked.get(form);
        if (!entry) return;
        entry.buttons.forEach(([b, label]) => { b.classList.remove('is-loading'); b.removeAttribute('aria-busy'); b.disabled = false; if (label !== null) b.textContent = label; });
        clearTimeout(entry.timer);
        locked.delete(form);
        delete form.dataset.locked;
        if (!locked.size) stopProgress();
    };

    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement) || form.method === 'dialog' || form.hasAttribute('data-no-lock')) return;
        if (e.defaultPrevented) return; // wurde von jemand anderem abgefangen (Bestätigung, Rückgängig-Frist, Skript)
        if (form.dataset.locked) { e.preventDefault(); return; } // zweiter Klick während des Sendens

        const own = [...form.querySelectorAll('button:not([type=button]):not([type=reset]), input[type=submit]')];
        const external = form.id ? [...document.querySelectorAll(`button[form="${form.id}"]`)] : [];
        const all = [...new Set([...own, ...external])];
        const trigger = e.submitter && all.includes(e.submitter) ? e.submitter : null;
        form.dataset.locked = '1';

        // Erst nach dem Absenden sperren, sonst fehlt der Name/Wert des geklickten Buttons in den Formulardaten.
        setTimeout(() => {
            const buttons = all.map((b) => {
                const label = b === trigger && b.dataset.loading && b.tagName === 'BUTTON' ? b.textContent : null;
                if (b === trigger) { b.classList.add('is-loading'); b.setAttribute('aria-busy', 'true'); if (label !== null) b.textContent = b.dataset.loading; }
                b.disabled = true;
                return [b, label];
            });
            // Rückfall, falls die Seite nicht wechselt (Datei-Download, Netzwerkfehler): nach 15 s wieder freigeben.
            locked.set(form, { buttons, timer: setTimeout(() => unlock(form), 15000) });
        }, 0);

        if (!form.target || form.target === '_self') startProgress();
    });

    // Zurück-Navigation aus dem Cache: nichts darf gesperrt bleiben.
    window.addEventListener('pageshow', (e) => { if (e.persisted) { [...locked.keys()].forEach(unlock); stopProgress(); } });

    // Links: gleiche Seite, normaler Klick, kein neuer Tab, kein Download.
    document.addEventListener('click', (e) => {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        const a = e.target.closest?.('a[href]');
        if (!a || (a.target && a.target !== '_self') || a.hasAttribute('download') || a.dataset.noProgress !== undefined) return;
        const url = new URL(a.href, location.href);
        if (url.origin !== location.origin || (url.pathname === location.pathname && url.search === location.search)) return;
        if (!/^https?:$/.test(url.protocol)) return;
        startProgress();
    });
    window.addEventListener('pagehide', () => clearTimeout(barTimer));
}

/* ---------- Kopieren ---------- */

export async function copy(text) {
    try {
        await navigator.clipboard.writeText(text);
    } catch (err) {
        const t = document.createElement('textarea');
        t.value = text;
        t.setAttribute('readonly', '');
        t.style.position = 'fixed';
        t.style.opacity = '0';
        document.body.appendChild(t);
        t.select();
        const ok = document.execCommand('copy');
        t.remove();
        if (!ok) throw err;
    }
}

function initCopy() {
    document.addEventListener('click', async (e) => {
        const btn = e.target.closest?.('[data-copy]');
        if (!btn) return;
        e.preventDefault();
        const target = btn.dataset.copyTarget ? document.querySelector(btn.dataset.copyTarget) : null;
        const text = target ? (target.value ?? target.textContent).trim() : btn.dataset.copy;
        try {
            await copy(text);
            btn.classList.add('is-copied');
            setTimeout(() => btn.classList.remove('is-copied'), 1500);
            toast('success', btn.dataset.copyLabel ? btn.dataset.copyLabel + ' kopiert.' : 'In die Zwischenablage kopiert.', { duration: 2500 });
        } catch (err) {
            toast('error', 'Kopieren war nicht möglich. Bitte von Hand markieren und kopieren.');
        }
    });
}

/* ---------- Relative Zeiten ---------- */

const rtf = typeof Intl !== 'undefined' && Intl.RelativeTimeFormat ? new Intl.RelativeTimeFormat('de-CH', { numeric: 'auto' }) : null;

function relative(date) {
    const s = Math.round((date.getTime() - Date.now()) / 1000);
    const abs = Math.abs(s);
    if (abs > 7 * 86400 || !rtf) return null; // ältere Zeitpunkte bleiben als Datum stehen
    if (abs < 45) return rtf.format(0, 'second') === 'jetzt' ? 'jetzt' : 'gerade eben';
    if (abs < 3600) return rtf.format(Math.round(s / 60), 'minute');
    if (abs < 86400) return rtf.format(Math.round(s / 3600), 'hour');
    return rtf.format(Math.round(s / 86400), 'day');
}

function initTimes() {
    const run = () => document.querySelectorAll('time[data-relative][datetime]').forEach((el) => {
        const d = new Date(el.getAttribute('datetime'));
        if (isNaN(d)) return;
        const r = relative(d);
        if (r) el.textContent = r;
    });
    run();
    setInterval(run, 60000);
}

/* ---------- Tabellen als Karten (nur Beschriftung; das Aussehen steckt im CSS) ---------- */

function initTables() {
    document.querySelectorAll('.table-stack table').forEach((table) => {
        const heads = [...table.querySelectorAll('thead th')].map((th) => th.textContent.replace(/\s+/g, ' ').trim());
        table.querySelectorAll('tbody tr').forEach((tr) => {
            let col = 0;
            [...tr.children].forEach((td) => {
                const span = td.colSpan || 1;
                if (span === 1 && heads[col]) td.setAttribute('data-label', heads[col]);
                col += span;
            });
        });
    });
}

/* ---------- Eingabefelder ---------- */

function initFields() {
    // Passwort anzeigen
    document.querySelectorAll('input[type=password]:not([data-no-toggle])').forEach((input) => {
        const wrap = document.createElement('div');
        wrap.className = 'pw-wrap';
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);
        input.classList.add('pw-input');
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'pw-toggle';
        b.setAttribute('aria-label', 'Passwort anzeigen');
        b.setAttribute('aria-pressed', 'false');
        b.innerHTML = ICON.eye;
        b.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            b.innerHTML = show ? ICON.eyeOff : ICON.eye;
            b.setAttribute('aria-pressed', String(show));
            b.setAttribute('aria-label', show ? 'Passwort verbergen' : 'Passwort anzeigen');
        });
        wrap.appendChild(b);
    });

    // Zeichenzähler und Auto-Höhe für Textfelder
    document.querySelectorAll('textarea').forEach((ta) => {
        const max = parseInt(ta.getAttribute('maxlength') || '0', 10);
        let out = null;
        if (max) {
            out = document.createElement('p');
            out.className = 'hint text-right tabular-nums';
            ta.insertAdjacentElement('afterend', out);
        }
        const update = () => {
            if (out) {
                const left = max - ta.value.length;
                out.textContent = `${ta.value.length} / ${max}`;
                out.classList.toggle('text-red-600', left < Math.max(10, max * 0.05));
            }
            if (!ta.hasAttribute('data-fixed')) {
                ta.style.height = 'auto';
                ta.style.height = Math.min(ta.scrollHeight + 2, window.innerHeight * 0.6) + 'px';
            }
        };
        ta.addEventListener('input', update);
        update();
    });

    // Nach einem Serverfehler zum ersten fehlerhaften Feld springen
    const bad = document.querySelector('[aria-invalid="true"]') || document.querySelector('.field-error')?.closest('div')?.querySelector('input, select, textarea');
    if (bad && !location.hash) {
        bad.scrollIntoView({ block: 'center', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
        bad.focus({ preventScroll: true });
    }
}

/** Entwurfs-Formulare: beim Verlassen mit ungespeicherten Änderungen nachfragen (der Browser zeigt seinen eigenen Dialog). */
function initDirty() {
    document.querySelectorAll('form[data-draft], form[data-warn-unsaved]').forEach((form) => {
        let dirty = false;
        let sending = false;
        form.addEventListener('input', () => { dirty = true; });
        form.addEventListener('change', () => { dirty = true; });
        form.addEventListener('submit', (e) => { if (!e.defaultPrevented) sending = true; });
        window.addEventListener('pageshow', () => { sending = false; });
        window.addEventListener('beforeunload', (e) => {
            if (!dirty || sending || form.dataset.locked) return;
            e.preventDefault();
            e.returnValue = '';
        });
    });
}

/* ---------- Nach oben, Tastenkürzel, Verbindung ---------- */

function initToTop() {
    const b = document.createElement('button');
    b.type = 'button';
    b.className = 'to-top';
    b.setAttribute('aria-label', 'Nach oben');
    b.innerHTML = ICON.up;
    b.hidden = true;
    b.addEventListener('click', () => window.scrollTo({ top: 0, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }));
    document.body.appendChild(b);
    let ticking = false;
    window.addEventListener('scroll', () => {
        if (ticking) return;
        ticking = true;
        requestAnimationFrame(() => { b.hidden = window.scrollY < 700; ticking = false; });
    }, { passive: true });
}

function initShortcuts() {
    const rows = [[`${MOD} + K oder /`, 'Schnellsuche öffnen'], ['?', 'Diese Übersicht'], ['Esc', 'Dialog oder Suche schliessen'], ['Tab', 'Zum nächsten Element']];
    let d = null;
    document.addEventListener('keydown', (e) => {
        if (e.key !== '?' || e.ctrlKey || e.metaKey || e.altKey) return;
        if (/^(INPUT|TEXTAREA|SELECT)$/.test(e.target.tagName) || e.target.isContentEditable) return;
        if (document.querySelector('dialog[open]')) return;
        e.preventDefault();
        if (!d) {
            d = document.createElement('dialog');
            d.className = 'dialog';
            d.setAttribute('aria-labelledby', 'vt-keys-title');
            d.innerHTML = `<div class="p-5 sm:p-6"><h2 id="vt-keys-title" class="text-base font-semibold">Tastenkürzel</h2><dl class="mt-3 space-y-2 text-sm"></dl><div class="mt-5 flex justify-end"><button type="button" class="btn btn-secondary">Schliessen</button></div></div>`;
            const dl = d.querySelector('dl');
            rows.forEach(([k, t]) => {
                const row = document.createElement('div');
                row.className = 'flex items-center justify-between gap-4';
                row.innerHTML = '<dt class="text-slate-600"></dt><dd><kbd></kbd></dd>';
                row.querySelector('dt').textContent = t;
                row.querySelector('kbd').textContent = k;
                dl.appendChild(row);
            });
            d.querySelector('button').addEventListener('click', () => d.close());
            d.addEventListener('click', (ev) => { if (ev.target === d) d.close(); });
            document.body.appendChild(d);
        }
        d.showModal();
    });
}

function initConnection() {
    let wasOffline = !navigator.onLine;
    window.addEventListener('offline', () => { wasOffline = true; });
    window.addEventListener('online', () => { if (wasOffline) toast('success', 'Wieder online.', { duration: 3000 }); wasOffline = false; });
}

export function initUi() {
    window.vt = { toast, ask, copy };
    initConfirm();
    initSubmit();
    initCopy();
    initConnection();
    const ready = () => { initTables(); initFields(); initDirty(); initTimes(); initToTop(); initShortcuts(); };
    document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', ready) : ready();
}
