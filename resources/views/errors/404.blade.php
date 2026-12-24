@extends('errors.layout')
@section('title', 'Seite nicht gefunden')
@section('code', 'Fehler 404')
@section('heading', 'Diese Seite gibt es nicht')
@section('message', 'Die Adresse stimmt nicht, oder der Inhalt wurde entfernt, zum Beispiel ein beendetes Event oder ein gelöschter Link.')
@section('icon')<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5M9 9l4 4M13 9l-4 4"/>@endsection
@section('actions')
    <a class="btn primary" href="{{ url('/') }}">Zur Startseite</a>
    <a class="btn" href="javascript:history.back()">Zurück</a>
@endsection
