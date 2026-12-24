@extends('errors.layout')
@section('title', 'Wartung')
@section('code', 'Wartung')
@section('heading', 'Gleich geht es weiter')
@section('message', 'Die Plattform wird gerade aktualisiert oder gewartet. Das dauert meist nur wenige Minuten.')
@section('icon')<path d="M14.5 6.5a4 4 0 0 0-5 5L4 17l3 3 5.5-5.5a4 4 0 0 0 5-5L15 12l-3-3z"/>@endsection
@section('actions')
    <a class="btn primary" href="javascript:location.reload()">Jetzt prüfen</a>
@endsection
@section('note', 'Diese Seite prüft alle 15 Sekunden von selbst, ob es wieder läuft.')
@push('scripts')
<script>
    // Echte Prüfung: erst wenn der Server nicht mehr mit 503 antwortet, wird neu geladen.
    setInterval(function () {
        fetch(location.href, { method: 'HEAD', cache: 'no-store', credentials: 'same-origin' })
            .then(function (r) { if (r.status !== 503) location.reload(); })
            .catch(function () {});
    }, 15000);
</script>
@endpush
