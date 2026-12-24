@extends('errors.layout')
@section('title', 'Sitzung abgelaufen')
@section('code', 'Fehler 419')
@section('heading', 'Die Sitzung ist abgelaufen')
@section('message', 'Die Seite war zu lange geöffnet, zum Beispiel weil die App im Hintergrund lag. Deine Eingaben wurden nicht gespeichert. Lade die Seite neu und versuche es erneut.')
@section('icon')<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>@endsection
@section('actions')
    <a class="btn primary" href="{{ url()->previous() ?: url('/') }}">Seite neu laden</a>
    <a class="btn" href="{{ url('/') }}">Zur Startseite</a>
@endsection
