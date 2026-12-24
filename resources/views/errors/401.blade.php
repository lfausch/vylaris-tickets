@extends('errors.layout')
@section('title', 'Anmeldung nötig')
@section('code', 'Fehler 401')
@section('heading', 'Bitte melde dich an')
@section('message', 'Für diese Seite brauchst du ein Konto. Nach der Anmeldung geht es weiter.')
@section('icon')<circle cx="12" cy="8" r="4"/><path d="M4 20a8 8 0 0 1 16 0"/>@endsection
@section('actions')
    <a class="btn primary" href="{{ route('login') }}">Anmelden</a>
    <a class="btn" href="{{ url('/') }}">Zur Startseite</a>
@endsection
