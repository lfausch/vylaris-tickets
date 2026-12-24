@extends('errors.layout')
@section('title', 'Kein Zugriff')
@section('code', 'Fehler 403')
@section('heading', 'Dafür fehlt dir die Berechtigung')
@section('message', $exception->getMessage() && ! str_contains($exception->getMessage(), 'This action') ? $exception->getMessage() : 'Dein Konto darf diesen Bereich nicht öffnen. Wende dich an die Person, die dir den Zugang einrichtet, falls du ihn brauchst.')
@section('icon')<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>@endsection
@section('actions')
    <a class="btn primary" href="{{ url('/') }}">Zur Startseite</a>
    @auth<a class="btn" href="javascript:history.back()">Zurück</a>@else<a class="btn" href="{{ route('login') }}">Anmelden</a>@endauth
@endsection
