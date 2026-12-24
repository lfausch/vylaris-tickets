@extends('errors.layout')
@section('title', 'Zu viele Anfragen')
@section('code', 'Fehler 429')
@section('heading', 'Gerade zu viele Anfragen')
@section('message', 'Es wurden in kurzer Zeit sehr viele Anfragen gesendet. Bitte warte einen Moment und versuche es dann erneut.')
@section('icon')<circle cx="12" cy="13" r="8"/><path d="M12 9v4l2.5 2M9 3h6"/>@endsection
@php($wait = (int) ($exception->getHeaders()['Retry-After'] ?? 0))
@section('actions')
    <a class="btn primary" href="javascript:location.reload()">Erneut versuchen</a>
    <a class="btn" href="{{ url('/') }}">Zur Startseite</a>
@endsection
@if ($wait > 0)@section('note', 'Das Limit wird in etwa '.($wait >= 90 ? ceil($wait / 60).' Minuten' : $wait.' Sekunden').' wieder frei.')@endif
