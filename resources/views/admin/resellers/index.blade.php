@extends('layouts.app')
@section('title', 'Reseller')
@section('subnav') @include('admin._subnav') @endsection
@section('content')
<div class="mb-6 flex items-center justify-between">
    <h1 class="page-title">Reseller</h1>
    <a href="{{ route('admin.resellers.create') }}" class="btn btn-primary">Reseller anlegen</a>
</div>
<div class="table-wrap table-stack">
    <table>
        <thead><tr><th>Name</th><th>Domain</th><th>Veranstalter</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($resellers as $r)
            <tr>
                <td class="font-medium">{{ $r->name }}</td>
                <td>{{ $r->domain ?? '–' }}</td>
                <td>{{ $r->organizers_count }}@if ($r->max_organizers !== null) / {{ $r->max_organizers }}@endif</td>
                <td>{{ $r->is_active ? 'Aktiv' : 'Gesperrt' }}</td>
                <td class="space-x-3 px-6 py-3 text-right">
                    <a class="text-brand" href="{{ route('reseller.dashboard', $r) }}">Öffnen</a>
                    <a class="text-brand" href="{{ route('admin.resellers.edit', $r) }}">Bearbeiten</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="px-6 py-4 text-slate-500">Noch keine Reseller.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $resellers->links() }}</div>
@endsection
