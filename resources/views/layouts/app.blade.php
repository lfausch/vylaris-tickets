@extends('layouts.base')
@section('body-class', 'has-tabbar')
@section('body')
@php
    $user = auth()->user();
    $myResellers = $user->resellers()->orderBy('name')->get();
    $myOrganizers = $user->organizers()->orderBy('name')->get();
    $activeOrganizer = request()->route('organizer');
    $activeReseller = request()->route('reseller');
@endphp
@php
    // Hauptziele für die Tab-Leiste am Handy (höchstens vier, dazu «Mehr»).
    $tabs = [];
    if ($activeOrganizer instanceof \App\Models\Organizer) {
        $o = $activeOrganizer;
        $tabs[] = ['Übersicht', 'home', route('organizer.dashboard', $o), request()->routeIs('organizer.dashboard')];
        if ($user->can('manage-organizer', $o)) {
            $tabs[] = ['Events', 'calendar', route('organizer.events.index', $o), request()->routeIs('organizer.events.*', 'organizer.tickets.*', 'organizer.seating.*', 'organizer.attendees.*', 'organizer.messages.*', 'organizer.wizard*', 'organizer.parties.*')];
        }
        if ($user->can('scan-organizer', $o)) {
            $tabs[] = ['Einlass', 'scan', route('organizer.scan.index', $o), request()->routeIs('organizer.scan.*')];
        }
        if ($user->can('sell-organizer', $o)) {
            $tabs[] = ['Kasse', 'cash', route('organizer.door.index', $o), request()->routeIs('organizer.door.*')];
        }
        if ($user->can('manage-organizer', $o)) {
            $tabs[] = ['Bestellungen', 'list', route('organizer.orders.all', $o), request()->routeIs('organizer.orders.*')];
        }
    } elseif ($activeReseller instanceof \App\Models\Reseller) {
        $tabs = [
            ['Übersicht', 'home', route('reseller.dashboard', $activeReseller), request()->routeIs('reseller.dashboard')],
            ['Veranstalter', 'building', route('reseller.organizers.index', $activeReseller), request()->routeIs('reseller.organizers.*')],
            ['Branding', 'palette', route('reseller.branding.edit', $activeReseller), request()->routeIs('reseller.branding.*')],
        ];
    } elseif (request()->routeIs('admin.*')) {
        $tabs = [
            ['Übersicht', 'home', route('admin.dashboard'), request()->routeIs('admin.dashboard')],
            ['Reseller', 'building', route('admin.resellers.index'), request()->routeIs('admin.resellers.*')],
            ['Veranstalter', 'calendar', route('admin.organizers.index'), request()->routeIs('admin.organizers.*')],
            ['Benutzer', 'users', route('admin.users.index'), request()->routeIs('admin.users.*')],
        ];
    } else {
        $tabs = [
            ['Übersicht', 'home', route('dashboard'), request()->routeIs('dashboard')],
            ['Konto', 'user', route('account.edit'), request()->routeIs('account.*')],
        ];
    }
    $tabs = array_slice($tabs, 0, 4);
@endphp
<div class="min-h-dvh lg:flex" x-data="{ nav: false, mobile: false, init() { const m = matchMedia('(max-width: 1023px)'); this.mobile = m.matches; m.addEventListener('change', (e) => { this.mobile = e.matches; if (!e.matches) this.nav = false; }); } }" @keydown.escape.window="nav = false">
    <div x-data="palette" @keydown.escape.window="open = false">
        <div x-show="open" x-cloak class="fixed inset-0 z-[70] flex items-start justify-center bg-black/50 px-4 pt-[12vh]" @click.self="open = false" role="dialog" aria-modal="true" aria-label="Schnellsuche">
            <div class="palette-panel w-full max-w-lg overflow-hidden rounded-2xl" @click.outside="open = false">
                <div class="flex items-center gap-3 border-b border-slate-200 px-4">
                    <x-icon name="search" :size="18" class="shrink-0 text-slate-400" />
                    <input x-ref="q" x-model="q" @input="i = 0" @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)" @keydown.enter.prevent="go()" type="search" autocomplete="off" placeholder="Wohin möchtest du?" aria-label="Seite suchen" class="min-h-12 w-full border-0 bg-transparent px-0 py-3 text-base text-slate-900 placeholder:text-slate-400 focus:outline-none">
                    <span class="kbd shrink-0">Esc</span>
                </div>
                <ul class="max-h-[50vh] overflow-y-auto p-2" role="listbox">
                    <template x-for="(r, n) in results" :key="r.href">
                        <li role="option" :aria-selected="n === i"><a :href="r.href" @mousemove="i = n" class="flex items-center justify-between gap-3 rounded-xl px-3 py-2.5 text-sm" :class="n === i ? 'bg-slate-100 text-slate-900' : 'text-slate-600'"><span x-text="r.label" class="truncate font-medium"></span><span x-text="r.group" class="shrink-0 text-xs text-slate-400"></span></a></li>
                    </template>
                    <li x-show="!results.length" class="px-3 py-6 text-center text-sm text-slate-500">Nichts gefunden.</li>
                </ul>
            </div>
        </div>
        <button type="button" class="hidden" x-ref="trigger" @click="show()" data-open-palette></button>
    </div>

    {{-- Seitenleiste: ab lg fest, sonst von links eingeschoben --}}
    <div x-show="nav" x-cloak x-transition.opacity class="fixed inset-0 z-40 bg-black/60 backdrop-blur-sm lg:hidden" @click="nav = false" aria-hidden="true"></div>
    <aside class="sidebar fixed inset-y-0 left-0 z-50 flex w-72 max-w-[85vw] flex-col -translate-x-full transition-transform duration-200 lg:sticky lg:top-0 lg:z-30 lg:h-dvh lg:w-64 lg:max-w-none lg:translate-x-0 lg:shrink-0"
           :class="{ '!translate-x-0': nav }" :inert="mobile && !nav" aria-label="Seitenleiste">
        <div class="flex items-center justify-between gap-2 px-4 pb-3 pt-[calc(1rem+env(safe-area-inset-top))]">
            <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-3 font-bold tracking-tight">
                @if ($brand['logo'])
                    <img src="{{ Storage::disk('public')->url($brand['logo']) }}" alt="" class="h-8 w-auto">
                @else
                    <span class="avatar h-8 w-8 rounded-lg text-sm">{{ mb_strtoupper(mb_substr($brand['name'], 0, 1)) }}</span>
                @endif
                <span class="truncate">{{ $brand['name'] }}</span>
            </a>
            <button type="button" class="icon-btn lg:hidden" @click="nav = false" aria-label="Menü schliessen"><x-icon name="x" /></button>
        </div>

        <div class="px-3 pb-3">
            <button type="button" data-open-palette-btn @click="document.querySelector('[data-open-palette]').click(); nav = false" class="flex min-h-10 w-full items-center gap-2 rounded-[10px] border border-slate-200 px-3 text-sm text-slate-500 hover:border-slate-300 hover:text-slate-700" style="background-color: var(--color-slate-50)">
                <x-icon name="search" :size="16" /><span class="flex-1 text-left">Suchen</span><span class="kbd hidden lg:inline-flex">Strg K</span>
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto px-3 pb-4 [scrollbar-width:thin]" data-palette aria-label="Hauptmenü">
            @hasSection('subnav')
                @yield('subnav')
            @else
                <x-nav-group>
                    <x-nav-item :href="route('dashboard')" icon="home" :active="request()->routeIs('dashboard')">Übersicht</x-nav-item>
                    <x-nav-item :href="route('account.edit')" icon="user" :active="request()->routeIs('account.*')">Mein Konto</x-nav-item>
                </x-nav-group>
                @can('platform-admin')
                    <x-nav-group label="Plattform">
                        <x-nav-item :href="route('admin.dashboard')" icon="shield">Administration</x-nav-item>
                    </x-nav-group>
                @endcan
            @endif
        </nav>

        <div class="relative border-t border-slate-200/70 p-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))]" x-data="{ menu: false }" @keydown.escape.window="menu = false" @click.outside="menu = false">
            <div x-show="menu" x-cloak role="menu"
                 x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2 scale-95" x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                 x-transition:leave="transition ease-in duration-120" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                 class="profile-menu absolute inset-x-3 bottom-full mb-2 max-h-[75dvh] overflow-y-auto rounded-2xl p-2">
                <div class="flex items-center gap-3 rounded-xl px-3 py-3">
                    <span class="avatar h-11 w-11 text-base">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                    <div class="min-w-0">
                        <div class="truncate text-sm font-bold text-slate-900">{{ $user->name }}</div>
                        <div class="truncate text-xs text-slate-500">{{ $user->email }}</div>
                        @if ($user->is_platform_admin)<span class="chip mt-1 !px-2 !py-0 text-[10px] !border-brand/40 !text-brand">Plattform-Admin</span>@endif
                    </div>
                </div>

                @if ($myResellers->isNotEmpty() || $myOrganizers->isNotEmpty())
                    <div class="mt-1 border-t border-slate-200/70 pt-2">
                        <div class="nav-group-label">Mandant wechseln</div>
                        @foreach ($myResellers as $r)
                            @php($on = $activeReseller?->id === $r->id)
                            <a role="menuitem" href="{{ route('tenant.switch', ['reseller', $r->id]) }}" class="nav-item {{ $on ? 'is-active' : '' }}">
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-brand/10 text-brand"><x-icon name="building" :size="15" /></span>
                                <span class="min-w-0 flex-1"><span class="block truncate">{{ $r->name }}</span><span class="block text-[10px] font-normal uppercase tracking-wider text-slate-500">Reseller</span></span>
                                @if ($on)<x-icon name="check" :size="16" />@endif
                            </a>
                        @endforeach
                        @foreach ($myOrganizers as $o)
                            @php($on = $activeOrganizer?->id === $o->id)
                            <a role="menuitem" href="{{ route('tenant.switch', ['organizer', $o->id]) }}" class="nav-item {{ $on ? 'is-active' : '' }}">
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-brand/10 text-brand"><x-icon name="flag" :size="15" /></span>
                                <span class="min-w-0 flex-1"><span class="block truncate">{{ $o->name }}</span><span class="block text-[10px] font-normal uppercase tracking-wider text-slate-500">Veranstalter</span></span>
                                @if ($on)<x-icon name="check" :size="16" />@endif
                            </a>
                        @endforeach
                        <a role="menuitem" href="{{ route('dashboard', ['alle' => 1]) }}" class="nav-item text-slate-500"><x-icon name="list" :size="16" />Alle Mandanten</a>
                    </div>
                @endif

                <div class="mt-1 border-t border-slate-200/70 pt-2">
                    <a role="menuitem" href="{{ route('account.edit') }}" class="nav-item"><x-icon name="user" :size="16" />Mein Konto</a>
                    <a role="menuitem" href="{{ route('push.edit') }}" class="nav-item"><x-icon name="bell" :size="16" />Benachrichtigungen</a>
                    @can('platform-admin')<a role="menuitem" href="{{ route('admin.dashboard') }}" class="nav-item"><x-icon name="shield" :size="16" />Administration</a>@endcan
                    <div class="flex items-center justify-between rounded-xl px-3 py-1 text-sm font-medium text-slate-600"><span>Darstellung</span><x-theme-toggle /></div>
                </div>

                <div class="mt-1 border-t border-slate-200/70 pt-2">
                    <form method="POST" action="{{ route('logout') }}" data-logout>@csrf
                        <button role="menuitem" class="nav-item !text-red-500"><x-icon name="logout" :size="16" />Abmelden</button>
                    </form>
                </div>
            </div>
            <button type="button" class="profile-trigger" @click="menu = !menu" :aria-expanded="menu" aria-haspopup="menu">
                <span class="avatar h-9 w-9 text-sm">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                <span class="min-w-0 flex-1"><span class="block truncate text-sm font-semibold text-slate-900">{{ $user->name }}</span><span class="block truncate text-xs text-slate-500">{{ $activeOrganizer?->name ?? $activeReseller?->name ?? $user->email }}</span></span>
                <span class="text-slate-400 transition-transform duration-200" :class="{ 'rotate-180': menu }"><x-icon name="chevron" :size="16" /></span>
            </button>
        </div>
    </aside>

    <div class="min-w-0 flex-1">
        {{-- Kopfleiste nur auf kleinen Bildschirmen --}}
        <header class="app-header flex items-center gap-2 border-b border-slate-200 px-3 py-1.5 lg:hidden">
            <button type="button" class="icon-btn" @click="nav = true" aria-label="Menü öffnen" :aria-expanded="nav"><x-icon name="menu" /></button>
            <span class="min-w-0 flex-1 truncate text-[15px] font-semibold tracking-tight">@yield('title', $brand['name'])</span>
            <button type="button" class="icon-btn" aria-label="Suchen" @click="document.querySelector('[data-open-palette]').click()"><x-icon name="search" /></button>
        </header>

        <div x-data="installHint" x-cloak x-show="visible" class="border-b border-brand/20 bg-brand/5 px-4 py-2 text-sm">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-3">
                <div>
                    <template x-if="canPrompt"><span>Als App installieren für schnelleren Zugriff auf Kasse und Einlass.</span></template>
                    <template x-if="!canPrompt && ios"><span>Als App speichern: Teilen-Symbol <span aria-hidden="true">⎙</span> antippen, dann «Zum Home-Bildschirm».</span></template>
                </div>
                <div class="flex shrink-0 gap-2">
                    <button type="button" x-show="canPrompt" class="btn btn-primary !px-3 !py-1" @click="install()">Installieren</button>
                    <button type="button" class="btn btn-ghost !px-3 !py-1" @click="dismiss()">Später</button>
                </div>
            </div>
        </div>

        <main id="main" tabindex="-1" class="rise mx-auto max-w-6xl px-4 py-6 sm:px-6 sm:py-8 lg:px-8 lg:py-10">
            <x-flash />
            @yield('content')
        </main>
    </div>

    {{-- Tab-Leiste: Hauptziele mit dem Daumen erreichbar (nur kleine Bildschirme) --}}
    <nav class="tabbar lg:hidden" aria-label="Schnellzugriff">
        @foreach ($tabs as [$label, $icon, $href, $on])
            <a href="{{ $href }}" class="tabbar-item {{ $on ? 'is-active' : '' }}" @if ($on) aria-current="page" @endif><x-icon :name="$icon" :size="22" /><span>{{ $label }}</span></a>
        @endforeach
        <button type="button" class="tabbar-item" @click="nav = true" :aria-expanded="nav"><x-icon name="menu" :size="22" /><span>Mehr</span></button>
    </nav>
</div>
@endsection
