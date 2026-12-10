@extends('layouts.app')
@section('title', 'Veranstalter')
@section('subnav') @include('reseller._subnav') @endsection
@section('content')
<div class="mb-6 flex items-center justify-between">
    <h1 class="page-title">Veranstalter</h1>
    @if ($reseller->canAddOrganizer())
        <a href="{{ route('reseller.organizers.create', $reseller) }}" class="btn btn-primary">Veranstalter anlegen</a>
    @else
        <span class="text-sm text-slate-500">Limit erreicht ({{ $reseller->max_organizers }})</span>
    @endif
</div>
@error('organizer')<div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ $message }}</div>@enderror
<div class="table-wrap">
    <table>
        <thead><tr><th>Name</th><th>Team</th><th>Events</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($organizers as $o)
            <tr>
                <td><a class="font-medium text-brand" href="{{ route('organizer.dashboard', $o) }}">{{ $o->name }}</a>
                    @foreach ($o->invitations as $inv)
                        <div class="mt-1 flex flex-wrap items-center gap-x-3 text-xs text-slate-500">
                            <span>Einladung an {{ $inv->email }} {{ $inv->expires_at->isPast() ? 'abgelaufen' : 'offen bis '.$inv->expires_at->format('d.m.Y') }}</span>
                            <form method="POST" action="{{ route('reseller.invitations.resend', [$reseller, $inv]) }}">@csrf<button class="text-brand">Erneut senden</button></form>
                            <form method="POST" action="{{ route('reseller.invitations.destroy', [$reseller, $inv]) }}">@csrf @method('DELETE')<button class="text-red-600">Zurückziehen</button></form>
                        </div>
                    @endforeach</td>
                <td>{{ $o->users_count }}</td>
                @php($ep = \App\Models\Reseller::percent($o->events_count, $reseller->max_events_per_organizer))
                <td class="{{ $ep === null ? '' : ($ep >= 100 ? 'font-medium text-red-600' : ($ep >= 80 ? 'font-medium text-amber-700' : '')) }}">{{ $o->events_count }}@if ($reseller->max_events_per_organizer !== null)<span class="text-slate-400"> / {{ $reseller->max_events_per_organizer }}</span>@endif</td>
                <td>{{ $o->is_active ? 'Aktiv' : 'Gesperrt' }}</td>
                <td class="text-right">
                    <div class="flex items-center justify-end gap-3">
                        <a href="{{ route('reseller.organizers.edit', [$reseller, $o]) }}" class="text-brand">Bearbeiten</a>
                        <form method="POST" action="{{ route('reseller.organizers.toggle', [$reseller, $o]) }}">@csrf @method('PATCH')
                            <button class="text-brand">{{ $o->is_active ? 'Sperren' : 'Aktivieren' }}</button>
                        </form>
                        <form method="POST" action="{{ route('reseller.organizers.destroy', [$reseller, $o]) }}" onsubmit="return confirm('Veranstalter «{{ $o->name }}» samt Events löschen?')">@csrf @method('DELETE')<button class="text-red-600">Löschen</button></form>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="px-6 py-4 text-slate-500">Noch keine Veranstalter.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $organizers->links() }}</div>
@endsection
