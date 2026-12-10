@props(['icon' => 'list', 'title', 'text' => null])
<div {{ $attributes->class(['empty']) }}>
    <div class="empty-icon"><x-icon :name="$icon" :size="22" /></div>
    <h2 class="text-base font-semibold text-slate-900">{{ $title }}</h2>
    @if ($text)<p class="mt-1 max-w-sm text-sm text-slate-500">{{ $text }}</p>@endif
    @if (! $slot->isEmpty())<div class="mt-5 flex flex-wrap justify-center gap-2">{{ $slot }}</div>@endif
</div>
