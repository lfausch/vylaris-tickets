{{-- Offline-Status des Scanners (muss innerhalb von x-data="scanner(...)" stehen). --}}
<div class="space-y-2" aria-live="polite">
    <div x-show="!online || queue.length" x-cloak class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="status">
        <span class="flex items-center gap-2"><x-icon name="flag" :size="16" />
            <span x-show="!online">Offline-Modus<span x-show="list"> mit gespeicherter Ticketliste</span><span x-show="!list"> ohne Ticketliste, Scans sind nicht möglich</span>.</span>
            <span x-show="online && queue.length"><span x-text="queue.length"></span> Scan(s) warten auf Abgleich.</span>
            <span x-show="!online && queue.length">(<span x-text="queue.length"></span> erfasst)</span>
        </span>
        <button type="button" class="btn btn-secondary btn-sm" x-show="online && queue.length" @click="sync()" :disabled="syncing"><span x-text="syncing ? 'Gleiche ab …' : 'Jetzt abgleichen'"></span></button>
    </div>
    <div x-show="syncNote && online && !queue.length" x-cloak class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm text-emerald-900" role="status" x-text="syncNote"></div>
    <div x-show="conflicts.length" x-cloak class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">
        <div class="mb-1 flex items-center justify-between gap-2"><strong>Widersprüche beim Abgleich</strong><button type="button" class="btn btn-ghost btn-sm" @click="conflicts = []">Schliessen</button></div>
        <p class="mb-2 text-xs">Diese Tickets waren auf dem Server schon eingelöst oder ungültig, obwohl sie offline akzeptiert wurden.</p>
        <ul class="space-y-1"><template x-for="c in conflicts" :key="c.code + c.at"><li><span class="font-mono" x-text="c.code"></span> <span x-text="c.name ? '· ' + c.name : ''"></span> · <span x-text="c.title"></span></li></template></ul>
    </div>
    <p x-show="list && online && !queue.length" x-cloak class="text-xs text-slate-500">Offline bereit: Ticketliste gespeichert <span x-text="listAge"></span>.</p>
</div>
