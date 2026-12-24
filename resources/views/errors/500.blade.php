@extends('errors.layout')
@section('title', 'Serverfehler')
@section('code', 'Fehler 500')
@section('heading', 'Hier ist etwas schiefgelaufen')
@section('message', 'Das liegt nicht an dir. Der Fehler wurde festgehalten. Versuche es in einem Moment noch einmal. Bleibt das Problem, melde dich bei der Betreiberin oder dem Betreiber dieser Plattform.')
@section('icon')<path d="M12 3 2 20h20z"/><path d="M12 10v4M12 17h.01"/>@endsection
@section('actions')
    <a class="btn primary" href="javascript:location.reload()">Erneut versuchen</a>
    <a class="btn" href="{{ url('/') }}">Zur Startseite</a>
@endsection
