@props(['lines' => 3, 'class' => ''])
{{-- Platzhalter, nur dort einsetzen, wo Inhalt wirklich nachgeladen wird. --}}
<div role="status" aria-label="Wird geladen" {{ $attributes->class(['space-y-2', $class]) }}>
    @for ($i = 0; $i < $lines; $i++)<div class="skeleton h-4" style="width: {{ $i === $lines - 1 ? 60 : 100 }}%"></div>@endfor
</div>
