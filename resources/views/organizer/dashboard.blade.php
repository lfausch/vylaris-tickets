@extends('layouts.app')
@section('title', $organizer->name)
@section('subnav') @include('organizer._subnav') @endsection
@section('content')
<x-page-header :title="$organizer->name" subtitle="Überblick über Verkauf und Events">
    @can('sell-organizer', $organizer)<a href="{{ route('organizer.door.index', $organizer) }}" class="btn btn-secondary"><x-icon name="cash" class="h-5 w-5"/>Abendkasse</a>@endcan
    @can('scan-organizer', $organizer)<a href="{{ route('organizer.scan.index', $organizer) }}" class="btn btn-primary"><x-icon name="scan" class="h-5 w-5"/>Einlass</a>@endcan
</x-page-header>
@unless ($organizer->is_active)
    <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">Dieser Veranstalter ist gesperrt.</div>
@endunless
<div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
    <div class="stat"><div class="stat-label">Umsatz (bezahlt)</div><div class="stat-value">{{ \App\Support\Money::format($revenue, $organizer->default_currency) }}</div></div>
    <div class="stat"><div class="stat-label">Verkaufte Tickets</div><div class="stat-value">{{ $ticketsSold }}</div></div>
    <div class="stat"><div class="stat-label">Team</div><div class="stat-value">{{ $memberCount }}</div></div>
    <div class="stat"><div class="stat-label">Währung</div><div class="stat-value">{{ $organizer->default_currency }}</div><div class="hint mt-1">{{ $organizer->vat_enabled ? 'MWST '.$organizer->vat_rate.' %' : 'ohne MWST' }}</div></div>
</div>
@if (count($steps))
<section class="card mt-6" aria-labelledby="onb-title">
    <div class="flex items-start justify-between gap-3">
        <div>
            <h2 id="onb-title" class="section-title !mb-0">So kommst du zum ersten Verkauf</h2>
            <p class="hint mt-1">{{ collect($steps)->where('done', true)->count() }} von {{ count($steps) }} Schritten erledigt</p>
        </div>
        <form method="POST" action="{{ route('organizer.onboarding.dismiss', $organizer) }}">@csrf<button class="btn btn-ghost btn-sm">Ausblenden</button></form>
    </div>
    <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuemin="0" aria-valuemax="{{ count($steps) }}" aria-valuenow="{{ collect($steps)->where('done', true)->count() }}" aria-label="Fortschritt der Einrichtung"><div class="h-full rounded-full bg-brand" style="width: {{ round(collect($steps)->where('done', true)->count() / count($steps) * 100) }}%"></div></div>
    <ol class="mt-3 divide-y divide-slate-100">
        @foreach ($steps as $st)
            <li>
                <a href="{{ $st['href'] }}" class="row-link !px-0">
                    <span class="flex min-w-0 flex-1 items-start gap-3">
                        <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full border {{ $st['done'] ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-300 text-transparent' }}" aria-hidden="true"><x-icon name="check" :size="12" /></span>
                        <span class="min-w-0"><span class="block font-medium {{ $st['done'] ? 'text-slate-500 line-through' : '' }}">{{ $st['label'] }}<span class="sr-only">{{ $st['done'] ? ' (erledigt)' : ' (offen)' }}</span></span><span class="hint block">{{ $st['hint'] }}</span></span>
                    </span>
                    <x-icon name="chevron" :size="16" class="shrink-0 -rotate-90 text-slate-400" />
                </a>
            </li>
        @endforeach
    </ol>
</section>
@endif

@if ($sales)
@php
    $pct = fn ($now, $before) => $before > 0 ? (int) round(($now - $before) / $before * 100) : null;
    $dRev = $pct($sales['cents'], $sales['prevCents']);
    $dTix = $pct($sales['tickets'], $sales['prevTickets']);
    $W = 720; $H = 110; $n = count($sales['days']); $slot = $W / $n; $bw = $slot * 0.68;
@endphp
<section class="card mt-6" aria-labelledby="sales-title">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h2 id="sales-title" class="section-title !mb-0">Verkäufe der letzten 30 Tage</h2>
            <p class="hint mt-1">Verkaufte Tickets pro Tag, verglichen mit den 30 Tagen davor</p>
        </div>
        <div class="flex gap-5 text-right">
            <div><div class="stat-label">Tickets</div><div class="text-xl font-bold">{{ $sales['tickets'] }}</div>
                @if ($dTix !== null)<div class="text-xs {{ $dTix >= 0 ? 'text-emerald-700' : 'text-red-700' }}">{{ $dTix >= 0 ? '+' : '' }}{{ $dTix }} % zur Vorperiode</div>@else<div class="hint">keine Vorperiode</div>@endif</div>
            <div><div class="stat-label">Umsatz</div><div class="text-xl font-bold">{{ \App\Support\Money::format($sales['cents'], $organizer->default_currency) }}</div>
                @if ($dRev !== null)<div class="text-xs {{ $dRev >= 0 ? 'text-emerald-700' : 'text-red-700' }}">{{ $dRev >= 0 ? '+' : '' }}{{ $dRev }} % zur Vorperiode</div>@else<div class="hint">keine Vorperiode</div>@endif</div>
        </div>
    </div>
    @if ($sales['tickets'] === 0)
        <p class="mt-4 rounded-xl bg-slate-50 px-4 py-6 text-center text-sm text-slate-500">In den letzten 30 Tagen gab es noch keine bezahlten Verkäufe.</p>
    @else
        <svg viewBox="0 0 {{ $W }} {{ $H + 22 }}" class="mt-4 h-auto w-full" role="img" aria-label="Balkendiagramm: {{ $sales['tickets'] }} verkaufte Tickets in 30 Tagen, Spitzentag {{ $sales['max'] }} Tickets">
            <line x1="0" y1="{{ $H }}" x2="{{ $W }}" y2="{{ $H }}" stroke="currentColor" class="text-slate-200" />
            <line x1="0" y1="{{ $H / 2 }}" x2="{{ $W }}" y2="{{ $H / 2 }}" stroke="currentColor" class="text-slate-100" stroke-dasharray="3 4" />
            <text x="0" y="10" class="fill-slate-400" font-size="10">{{ $sales['max'] }}</text>
            @foreach ($sales['days'] as $i => $d)
                @php($h = $d['tickets'] > 0 ? max(3, $d['tickets'] / $sales['max'] * ($H - 14)) : 0)
                <rect x="{{ round($i * $slot + ($slot - $bw) / 2, 1) }}" y="{{ round($H - $h, 1) }}" width="{{ round($bw, 1) }}" height="{{ round($h, 1) }}" rx="2" fill="var(--brand-ui)"><title>{{ $d['date']->translatedFormat('d.m.') }}: {{ $d['tickets'] }} Ticket(s), {{ \App\Support\Money::format($d['cents'], $organizer->default_currency) }}</title></rect>
            @endforeach
            @foreach ([0, (int) floor($n / 2), $n - 1] as $i)
                <text x="{{ round($i * $slot + $slot / 2, 1) }}" y="{{ $H + 16 }}" text-anchor="{{ $i === 0 ? 'start' : ($i === $n - 1 ? 'end' : 'middle') }}" class="fill-slate-500" font-size="11">{{ $sales['days'][$i]['date']->format('d.m.') }}</text>
            @endforeach
        </svg>
    @endif
</section>
@endif

<h2 class="section-title mt-8">Anstehende Events</h2>
@if ($upcoming->isEmpty())
    <x-empty-state icon="calendar" title="Keine anstehenden Events" text="Sobald du ein Event anlegst, erscheint es hier." />
@else
<div class="card divide-y divide-slate-100 p-0 overflow-hidden">
    @foreach ($upcoming as $e)
        @can('manage-organizer', $organizer)
            <a href="{{ route('organizer.events.show', [$organizer, $e]) }}" class="row-link"><span class="font-medium">{{ $e->title }}</span><span class="text-sm text-slate-500">{{ $e->starts_at->format('d.m.Y H:i') }}</span></a>
        @else
            <div class="row-link"><span class="font-medium">{{ $e->title }}</span><span class="text-sm text-slate-500">{{ $e->starts_at->format('d.m.Y H:i') }}</span></div>
        @endcan
    @endforeach
</div>
@endif
@endsection
@section('content')
<h1 class="mb-6 text-2xl font-bold">{{ $organizer->name }}</h1>
@unless ($organizer->is_active)
    <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">Dieser Veranstalter ist gesperrt.</div>
@endunless
<div class="grid gap-4 sm:grid-cols-3">
    <div class="card"><div class="text-sm text-slate-500">Teammitglieder</div><div class="text-3xl font-bold">{{ $memberCount }}</div></div>
    <div class="card"><div class="text-sm text-slate-500">Währung</div><div class="text-3xl font-bold">{{ $organizer->default_currency }}</div></div>
    <div class="card"><div class="text-sm text-slate-500">MWST</div><div class="text-3xl font-bold">{{ $organizer->vat_enabled ? $organizer->vat_rate.' %' : 'aus' }}</div></div>
</div>
<div class="card mt-6 text-sm text-slate-600">Events, Ticketverkauf, Abendkasse und Einlass folgen in den nächsten Ausbaustufen.</div>
@endsection
