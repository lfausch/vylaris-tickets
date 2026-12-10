@extends('mail.layout', ['reseller' => $event->organizer->reseller, 'footer' => $event->organizer->name])
@section('content')
<h1 style="font-size:20px;margin:0 0 12px">Gute Neuigkeiten, {{ $entry->name }}!</h1>
<p>Für <strong>{{ $event->title }}</strong> sind wieder Tickets verfügbar. Wir haben {{ $entry->quantity }} {{ $entry->quantity === 1 ? 'Platz' : 'Plätze' }} für dich im Blick @if ($entry->claim_until) und halten dir den Vortritt bis <strong>{{ $entry->claim_until->format('d.m.Y, H:i') }} Uhr</strong>@endif. Danach rückt die nächste Person auf der Warteliste nach.</p>
<p><a href="{{ $url }}" style="display:inline-block;background:#1867f8;color:#fff;text-decoration:none;padding:10px 18px;border-radius:8px;font-weight:bold">Jetzt Tickets sichern</a></p>
@endsection
