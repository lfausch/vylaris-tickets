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
