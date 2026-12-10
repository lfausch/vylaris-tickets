@props(['title', 'subtitle' => null, 'back' => null, 'backLabel' => 'Zurück'])
<header class="page-head">
    <div class="min-w-0">
        @if ($back)<a href="{{ $back }}" class="mb-1.5 inline-flex items-center gap-1 text-sm text-slate-500 hover:text-slate-900"><x-icon name="arrow-left" :size="14" />{{ $backLabel }}</a>@endif
        <h1 class="page-title">{{ $title }}</h1>
        @if ($subtitle)<p class="page-sub">{{ $subtitle }}</p>@endif
    </div>
    @if (! $slot->isEmpty())<div class="flex flex-wrap items-center gap-2">{{ $slot }}</div>@endif
</header>
