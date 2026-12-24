@extends('layouts.app')
@section('title', 'Updates')
@section('subnav') @include('admin._subnav') @endsection
@php
    use App\Services\Updater;
    use Illuminate\Support\Carbon;
    $date = fn ($iso) => $iso ? Carbon::parse($iso)->timezone(config('app.timezone'))->translatedFormat('d. F Y') : null;
    $hasNewer = $latest && $latest['newer'];
    $behind = count($newer);
@endphp
@section('content')
<x-page-header title="Updates" subtitle="Installierte Version, verfügbare Updates und was sich geändert hat.">
    <a href="{{ route('admin.update', ['refresh' => 1]) }}" class="btn btn-ghost"><x-icon name="refresh" :size="16" />Erneut prüfen</a>
</x-page-header>

@error('update')
    <div class="mb-6 flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"><x-icon name="alert" :size="18" class="mt-0.5" /><span>{{ $message }}</span></div>
@enderror

<div class="grid gap-6 lg:grid-cols-3">
    <div class="space-y-6 lg:col-span-2">

        {{-- Status --}}
        <section class="card">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <div class="text-sm text-slate-500">Installierte Version</div>
                    <div class="mt-0.5 text-3xl font-bold tracking-tight">{{ $current }}</div>
                </div>
                @if ($error)
                    <span class="badge badge-warning"><x-icon name="alert" :size="13" />Prüfung nicht möglich</span>
                @elseif ($hasNewer)
                    <span class="badge badge-brand"><x-icon name="download" :size="13" />Update verfügbar</span>
                @elseif ($latest)
                    <span class="badge badge-success"><x-icon name="check" :size="13" />Aktuell</span>
                @endif
            </div>

            @if ($error)
                <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ $error }}</div>
            @elseif ($hasNewer)
                <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="text-sm text-emerald-900">Neueste Version</div>
                            <div class="flex items-center gap-2 text-xl font-bold text-emerald-900">{{ $latest['version'] }}@if (! empty($latest['prerelease']))<span class="badge badge-warning">Beta</span>@endif</div>
                            <div class="mt-0.5 text-xs text-emerald-800">
                                @if ($date($latest['published_at'] ?? null)) Veröffentlicht am {{ $date($latest['published_at']) }}@endif
                                @if ($behind > 1) · {{ $behind }} Versionen neuer als deine @endif
                            </div>
                        </div>
                        @if ($latest['url'])
                            <a href="{{ $latest['url'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-sm text-emerald-900 underline-offset-2 hover:underline">Auf GitHub ansehen<x-icon name="external" :size="13" /></a>
                        @endif
                    </div>
                    @if ($latest['zip_url'])
                        <form method="POST" action="{{ route('admin.update.install') }}" data-confirm="{{ ! empty($latest['prerelease']) ? 'Das ist eine Beta-Version und noch nicht als stabil freigegeben. Trotzdem installieren? Die Seite ist kurz im Wartungsmodus.' : 'Update jetzt installieren? Die Seite ist kurz im Wartungsmodus.' }}" data-confirm-title="Update installieren" data-confirm-tone="neutral" class="mt-4 space-y-2">@csrf
                            <input type="hidden" name="version" value="{{ $latest['version'] }}">
                            <button class="btn btn-primary"><x-icon name="download" :size="16" />Jetzt auf {{ $latest['version'] }} aktualisieren</button>
                            @if (! empty($latest['prerelease']))<p class="text-xs font-medium text-amber-800">Beta-Version: Sie ist noch nicht als stabil freigegeben und kann Fehler enthalten.</p>@endif
                            <p class="text-xs text-emerald-900/80">Vorher wird automatisch eine Sicherung erstellt. Bei einem Fehler wird zurückgerollt. Bitte das Fenster während der Installation nicht schliessen.</p>
                        </form>
                    @endif
                </div>
            @elseif ($latest)
                <p class="mt-4 text-sm text-slate-600">Du verwendest die neueste Version.@if ($date($latest['published_at'] ?? null)) Sie ist seit dem {{ $date($latest['published_at']) }} verfügbar.@endif</p>
            @endif
        </section>

        {{-- Neu seit der installierten Version --}}
        @if ($newer)
            <section class="card" x-data="{ open: 0 }">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-base font-semibold">Neu seit deiner Version</h2>
                    <span class="badge badge-brand">{{ $behind }} {{ $behind === 1 ? 'Version' : 'Versionen' }}</span>
                </div>
                <div class="mt-4 divide-y divide-slate-100">
                    @foreach ($newer as $i => $r)
                        @php $html = Updater::renderNotes($r['notes']); @endphp
                        <article class="py-3 first:pt-0 last:pb-0" x-data="{ show: {{ $i === 0 ? 'true' : 'false' }} }">
                            <button type="button" class="flex w-full items-center justify-between gap-3 text-left" @click="show = !show" :aria-expanded="show">
                                <span class="flex flex-wrap items-center gap-2">
                                    <span class="text-lg font-semibold">{{ $r['version'] }}</span>
                                    @if ($i === 0)<span class="badge badge-success">Neueste</span>@endif
                                    @if (! empty($r['prerelease']))<span class="badge badge-warning">Beta</span>@endif
                                    @if ($date($r['published_at']))<span class="text-xs text-slate-500">{{ $date($r['published_at']) }}</span>@endif
                                </span>
                                <x-icon name="chevron" :size="18" class="text-slate-400 transition-transform" ::class="show ? '' : 'rotate-180'" />
                            </button>
                            <div x-show="show" x-cloak class="mt-3">
                                @if ($html)
                                    <div class="release-notes">{!! $html !!}</div>
                                @else
                                    <p class="text-sm text-slate-500">Zu dieser Version gibt es keine Beschreibung.</p>
                                @endif
                                @if ($r['url'])<a href="{{ $r['url'] }}" target="_blank" rel="noopener noreferrer" class="mt-3 inline-flex items-center gap-1 text-xs text-slate-500 hover:text-brand">Release auf GitHub<x-icon name="external" :size="12" /></a>@endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Frühere Versionen --}}
        @if ($older)
            <section class="card">
                <h2 class="text-base font-semibold">{{ $newer ? 'Frühere Versionen' : 'Letzte Versionen' }}</h2>
                <div class="mt-4 divide-y divide-slate-100">
                    @foreach ($older as $r)
                        @php $html = Updater::renderNotes($r['notes']); $isCurrent = $r['version'] === $current; @endphp
                        <article class="py-3 first:pt-0 last:pb-0" x-data="{ show: false }">
                            <button type="button" class="flex w-full items-center justify-between gap-3 text-left" @click="show = !show" :aria-expanded="show">
                                <span class="flex flex-wrap items-center gap-2">
                                    <span class="font-semibold">{{ $r['version'] }}</span>
                                    @if ($isCurrent)<span class="badge badge-brand">Installiert</span>@endif
                                    @if (! empty($r['prerelease']))<span class="badge badge-warning">Beta</span>@endif
                                    @if ($date($r['published_at']))<span class="text-xs text-slate-500">{{ $date($r['published_at']) }}</span>@endif
                                </span>
                                <x-icon name="chevron" :size="18" class="text-slate-400 transition-transform" ::class="show ? '' : 'rotate-180'" />
                            </button>
                            <div x-show="show" x-cloak class="mt-3">
                                @if ($html)
                                    <div class="release-notes">{!! $html !!}</div>
                                @else
                                    <p class="text-sm text-slate-500">Zu dieser Version gibt es keine Beschreibung.</p>
                                @endif
                                @if ($r['url'])<a href="{{ $r['url'] }}" target="_blank" rel="noopener noreferrer" class="mt-3 inline-flex items-center gap-1 text-xs text-slate-500 hover:text-brand">Release auf GitHub<x-icon name="external" :size="12" /></a>@endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        @if (! $newer && ! $older && ! $error)
            <section class="card text-sm text-slate-500">Die Änderungsliste konnte gerade nicht geladen werden. Mit «Erneut prüfen» versuchst du es noch einmal.</section>
        @endif
    </div>

    <aside class="space-y-6">
        @if ($status)
            @php
                $state = $status['state'] ?? 'running';
                $tone = ['ok' => 'badge-success', 'failed' => 'badge-danger'][$state] ?? 'badge-warning';
                $label = ['ok' => 'Erfolgreich', 'failed' => 'Fehlgeschlagen'][$state] ?? 'Läuft';
            @endphp
            <section class="card">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-base font-semibold">Letzter Vorgang</h2>
                    <span class="badge {{ $tone }}">{{ $label }}</span>
                </div>
                <p class="mt-1 text-xs text-slate-500">{{ Carbon::parse($status['at'])->timezone(config('app.timezone'))->format('d.m.Y H:i') }}@if (! empty($status['version'])) · Version {{ $status['version'] }}@endif</p>
                <p class="mt-3 text-sm text-slate-700">{{ $status['message'] }}</p>
            </section>
        @endif

        <section class="card">
            <h2 class="text-base font-semibold">Update-Kanal</h2>
            <form method="POST" action="{{ route('admin.update.channel') }}" class="mt-3">@csrf @method('PUT')
                <div class="segmented w-full" role="group" aria-label="Update-Kanal">
                    @foreach ($channels as $key => $label)
                        <button type="submit" name="channel" value="{{ $key }}" class="flex-1 {{ $channel === $key ? 'is-active' : '' }}" aria-pressed="{{ $channel === $key ? 'true' : 'false' }}">{{ $label }}</button>
                    @endforeach
                </div>
            </form>
            <p class="mt-3 text-xs text-slate-500">
                @if ($channel === 'beta')
                    Du bekommst auch Beta-Versionen, bevor sie als stabil freigegeben sind. Sie können Fehler enthalten. Erscheint die Stable-Version, wird sie normal als Update angeboten.
                @else
                    Du bekommst nur geprüfte, stabile Versionen. Wähle «Beta», um neue Funktionen früher zu testen.
                @endif
            </p>
        </section>

        <section class="card">
            <h2 class="text-base font-semibold">Server</h2>
            <dl class="mt-3 space-y-2 text-sm">
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Composer</dt><dd class="text-right font-medium">{{ $deps['composer'] ?? 'nicht gefunden' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">PHP (Konsole)</dt><dd class="text-right font-medium">{{ $deps['php'] ?? 'nicht gefunden' }}</dd></div>
            </dl>
            <p class="mt-4 border-t border-slate-100 pt-3 text-xs text-slate-500">Scheitert das Update hier, kannst du es in der Server-Konsole neu anstossen:</p>
            <code class="mt-1.5 block overflow-x-auto rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs">php artisan tickets:update</code>
        </section>

        <section class="card text-xs text-slate-500">
            <div class="mb-1.5 flex items-center gap-1.5 text-sm font-medium text-slate-700"><x-icon name="shield" :size="16" />Sichere Quelle</div>
            Updates werden ausschliesslich aus dem offiziellen Repository <code>{{ Updater::REPOSITORY }}</code> über eine verschlüsselte HTTPS-Verbindung geladen. Beta-Versionen gibt es nur, wenn du den Beta-Kanal wählst.
        </section>
    </aside>
</div>
@endsection
