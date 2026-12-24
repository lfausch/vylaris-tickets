@props(['at'])
@php($t = $at instanceof \Carbon\CarbonInterface ? $at : ($at ? \Illuminate\Support\Carbon::parse($at) : null))
@if ($t)
    {{-- Ohne Skript steht das Datum da; mit Skript wird es bis zu 7 Tage zurück relativ («vor 5 Minuten»), Details beim Darüberfahren. --}}
    <time datetime="{{ $t->toIso8601String() }}" title="{{ $t->timezone(config('app.timezone'))->format('d.m.Y H:i') }}" data-relative {{ $attributes }}>{{ $t->timezone(config('app.timezone'))->format('d.m.Y H:i') }}</time>
@else
    <span class="text-slate-400">–</span>
@endif
