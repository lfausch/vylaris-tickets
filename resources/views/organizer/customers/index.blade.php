@extends('layouts.app')
@section('title', 'Kunden')
@section('subnav') @include('organizer._subnav') @endsection
@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="page-title">Kunden</h1>
        <p class="text-sm text-slate-500">Alle Käufer mit bezahlter Bestellung, zusammengefasst nach E-Mail-Adresse.</p>
    </div>
    <a href="{{ route('organizer.customers.export', [$organizer, 'q' => $q ?: null]) }}" class="btn btn-ghost"><x-icon name="download" :size="16" />CSV exportieren</a>
</div>
<form method="GET" class="mb-4 flex gap-2"><input name="q" value="{{ $q }}" class="input !w-72" placeholder="Name oder E-Mail" aria-label="Suche"><button class="btn btn-ghost">Suchen</button>@if ($q)<a href="{{ route('organizer.customers.index', $organizer) }}" class="self-center text-sm text-slate-500 hover:text-brand">Zurücksetzen</a>@endif</form>
<div class="table-wrap table-stack">
    <table>
        <thead><tr><th>Name</th><th>E-Mail</th><th class="text-right">Bestellungen</th><th class="text-right">Tickets</th><th class="text-right">Umsatz</th><th>Zuletzt</th></tr></thead>
        <tbody>
        @forelse ($customers as $c)
            <tr>
                <td class="font-medium">{{ $c->name }}</td>
                <td><a class="text-brand" href="mailto:{{ $c->email }}">{{ $c->email }}</a></td>
                <td class="text-right">{{ $c->orders_count }}</td>
                <td class="text-right">{{ $c->tickets_count }}</td>
                <td class="text-right">{{ number_format($c->revenue_cents / 100, 2, '.', '’') }}</td>
                <td class="text-slate-500">{{ $c->last_at ? \Illuminate\Support\Carbon::parse($c->last_at)->format('d.m.Y') : '' }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-6 py-4 text-slate-500">Noch keine Kunden.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $customers->links() }}</div>
<p class="mt-3 text-xs text-slate-500">Umsatz in den jeweiligen Bestellwährungen zusammengezählt. Bei gemischten Währungen bitte den CSV-Export prüfen.</p>
@endsection
