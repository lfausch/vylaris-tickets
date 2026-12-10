@extends('layouts.app')
@section('title', 'Veranstalter')
@section('subnav') @include('admin._subnav') @endsection
@section('content')
<h1 class="page-title mb-6">Veranstalter</h1>
@error('organizer')<div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ $message }}</div>@enderror
<form method="GET" class="mb-4 flex gap-2"><input name="q" value="{{ request('q') }}" class="input !w-72" placeholder="Name suchen" aria-label="Suche"><button class="btn btn-ghost">Suchen</button></form>
<div class="table-wrap">
    <table>
        <thead><tr><th>Name</th><th>Reseller</th><th>Events</th><th>Team</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($organizers as $o)
            <tr>
                <td><a class="font-medium text-brand" href="{{ route('organizer.dashboard', $o) }}">{{ $o->name }}</a></td>
                <td>{{ $o->reseller?->name ?? 'Direkt' }}</td>
                <td>{{ $o->events_count }}</td>
                <td>{{ $o->users_count }}</td>
                <td>{!! $o->is_active ? '<span class="chip !border-emerald-500/40 !text-emerald-600">Aktiv</span>' : '<span class="chip !border-red-500/40 !text-red-500">Gesperrt</span>' !!}</td>
                <td>
                    <div class="flex items-center justify-end gap-3">
                        <a class="text-brand" href="{{ route('admin.organizers.edit', $o) }}">Bearbeiten</a>
                        <form method="POST" action="{{ route('admin.organizers.destroy', $o) }}" onsubmit="return confirm('Veranstalter «{{ $o->name }}» samt Events löschen?')">@csrf @method('DELETE')<button class="text-red-600">Löschen</button></form>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-6 py-4 text-slate-500">Keine Veranstalter gefunden.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $organizers->links() }}</div>
@endsection
