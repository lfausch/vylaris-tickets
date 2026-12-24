<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <title>@yield('title') · Hinweis</title>
    {{-- Eigenständig und ohne Datenbank oder Build-Dateien, damit die Seite auch bei einem Serverfehler erscheint. --}}
    <style>
        :root { --bg: #f5f6f8; --card: #fff; --text: #0f172a; --muted: #475569; --line: #e2e8f0; --brand: #1867f8; --soft: #eef2ff; }
        @media (prefers-color-scheme: dark) { :root { --bg: #0c0e13; --card: #14171e; --text: #f1f5f9; --muted: #a3acb9; --line: #262b36; --brand: #6ea0ff; --soft: #1b2236; } }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100dvh; display: flex; align-items: center; justify-content: center; padding: 1rem; font-family: ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif; background: var(--bg); color: var(--text); line-height: 1.55; }
        main { width: 100%; max-width: 28rem; background: var(--card); border: 1px solid var(--line); border-radius: 1rem; padding: 2rem 1.5rem; text-align: center; }
        .icon { width: 3rem; height: 3rem; margin: 0 auto 1rem; display: flex; align-items: center; justify-content: center; border-radius: 9999px; background: var(--soft); color: var(--brand); }
        .code { font-size: .75rem; font-weight: 600; letter-spacing: .08em; color: var(--muted); text-transform: uppercase; }
        h1 { margin: .25rem 0 .5rem; font-size: 1.375rem; line-height: 1.25; }
        p { margin: 0; color: var(--muted); }
        .actions { display: flex; flex-wrap: wrap; gap: .5rem; justify-content: center; margin-top: 1.5rem; }
        .btn { display: inline-flex; align-items: center; justify-content: center; min-height: 2.5rem; padding: .5rem 1rem; border-radius: .625rem; border: 1px solid var(--line); background: var(--card); color: var(--text); font: inherit; font-size: .875rem; font-weight: 600; text-decoration: none; cursor: pointer; }
        .btn:hover { border-color: var(--muted); }
        .btn.primary { background: var(--brand); border-color: var(--brand); color: #fff; }
        @media (prefers-color-scheme: dark) { .btn.primary { color: #0c0e13; } }
        .btn:focus-visible { outline: 2px solid var(--brand); outline-offset: 2px; }
        .note { margin-top: 1.25rem; font-size: .8125rem; }
    </style>
</head>
<body>
<main role="main">
    <div class="icon" aria-hidden="true">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $__env->yieldContent('icon', '<circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16.5h.01"/>') !!}</svg>
    </div>
    <div class="code">@yield('code')</div>
    <h1>@yield('heading')</h1>
    <p>@yield('message')</p>
    <div class="actions">@yield('actions')</div>
    @hasSection('note')<p class="note">@yield('note')</p>@endif
</main>
@stack('scripts')
</body>
</html>
