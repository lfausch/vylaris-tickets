@php($toasts = array_filter([
    ['type' => 'success', 'text' => session('status')],
    ['type' => 'warning', 'text' => session('warning')],
    ['type' => 'error', 'text' => session('error_status')],
], fn ($t) => filled($t['text'])))
@if ($toasts)
    <div class="toasts" aria-live="polite">
        @foreach ($toasts as $t)
            <div class="toast" role="{{ $t['type'] === 'error' ? 'alert' : 'status' }}" x-data="{ open: true }" x-show="open" x-cloak
                 @if ($t['type'] === 'success') x-init="setTimeout(() => open = false, 6000)" @endif
                 x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
                <span class="mt-0.5 shrink-0 {{ ['success' => 'text-emerald-600', 'warning' => 'text-amber-600', 'error' => 'text-red-600'][$t['type']] }}"><x-icon :name="['success' => 'check', 'warning' => 'flag', 'error' => 'x'][$t['type']]" :size="18" /></span>
                <span class="min-w-0 flex-1 leading-snug">{{ $t['text'] }}</span>
                <button type="button" class="-mr-1 -mt-0.5 shrink-0 rounded-md p-1 text-slate-400 hover:text-slate-700" @click="open = false" aria-label="Schliessen"><x-icon name="x" :size="16" /></button>
            </div>
        @endforeach
    </div>
@endif
