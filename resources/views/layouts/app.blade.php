<!DOCTYPE html>
{{-- Screens still in Blade: the same theme tokens, fonts and header as the React screens (AppLayout.tsx). --}}
<html lang="pt-BR" data-theme="{{ $player['theme'] }}" style="@foreach ($player['colors'] as $name => $color)--theme-{{ $name }}: {{ $color }}; @endforeach">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Treino') - {{ config('app.name') }}</title>
    @vite('resources/css/app.css')
    <style>
        body { line-height: 1.55; }
        main h1 { font-family: var(--font-display); font-size: 28px; font-weight: 600; letter-spacing: -0.01em; line-height: 1.2; margin: 0 0 20px; }
        main h2 { font-family: var(--font-display); font-size: 17px; font-weight: 600; margin: 0 0 10px; }
        main h3 { font-size: 15px; font-weight: 600; margin: 12px 0 6px; }
        main p { margin: 0 0 10px; }
        main ul, main ol { margin: 0 0 10px; padding-left: 22px; list-style: revert; }
        main a:not(.button) { color: var(--color-accent); text-decoration: underline; text-underline-offset: 2px; }
        .card { background: var(--color-surface); border: 1px solid var(--color-frame); border-radius: 12px; padding: 18px 20px; margin-bottom: 18px; box-shadow: var(--shadow-card); }
        .button { display: inline-flex; align-items: center; gap: 6px; height: 40px; background: var(--color-primary); color: var(--color-on-primary); border: 1px solid transparent; border-radius: 8px; padding: 0 16px; font-size: 14px; font-weight: 600; cursor: pointer; text-decoration: none; transition: background-color .15s; }
        .button:hover { background: var(--color-primary-hover); }
        .button:disabled { opacity: .6; cursor: default; }
        .button.secondary { background: var(--color-surface); color: var(--color-fg); border-color: var(--color-border); }
        .button.secondary:hover { background: var(--color-surface-subtle); }
        .button.danger { background: var(--color-surface); color: var(--color-danger); border-color: var(--color-border); }
        .button.danger:hover { background: var(--color-danger-subtle); }
        .alert { padding: 12px 16px; border-radius: 10px; margin-bottom: 16px; background: var(--color-accent-subtle); border: 1px solid var(--color-border); }
        .alert.error { background: var(--color-danger-subtle); color: var(--color-danger); }
        .alert.success { background: var(--color-success-subtle); color: var(--color-success); }
        .code { font-family: var(--font-mono); font-size: 13px; background: var(--color-surface); border: 1px solid var(--color-border); border-radius: 10px; overflow-x: auto; }
        .code table { border-collapse: collapse; width: 100%; }
        .code td { padding: 0 12px; white-space: pre; vertical-align: top; }
        .code td.line-number { width: 1%; text-align: right; color: var(--color-fg-subtle); user-select: none; border-right: 1px solid var(--color-border); }
        .code tr.highlight td { background: var(--color-attention-subtle); }
        .code-editor { width: 100%; font-family: var(--font-mono); font-size: 13px; tab-size: 4; white-space: pre; }
        .chat-message { background: var(--color-surface-subtle); border: 1px solid var(--color-border); border-radius: 12px; padding: 10px 14px; max-width: 760px; }
        .steps { border-collapse: collapse; width: 100%; font-size: 13px; margin: 8px 0; }
        .steps th, .steps td { border: 1px solid var(--color-border); padding: 6px 8px; text-align: left; vertical-align: top; }
        .steps th { background: var(--color-surface-subtle); font-weight: 600; }
        .steps tr.highlight td { background: var(--color-attention-subtle); }
        pre.inline { font-family: var(--font-mono); background: var(--color-surface-sunken); border: 1px solid var(--color-border); border-radius: 8px; padding: 8px 12px; white-space: pre-wrap; margin: 4px 0; }
        main table:not(.steps):not(.code table) th { font-weight: 600; }
        input[type=text], input[type=number], input[type=date], input[type=file], textarea, select { font: inherit; padding: 8px 12px; border: 1px solid var(--color-border); border-radius: 8px; width: 100%; background: var(--color-surface); color: var(--color-fg); }
        input[type=radio], input[type=checkbox] { accent-color: var(--color-primary); }
        input:focus, textarea:focus, select:focus { outline: none; border-color: var(--color-focus); box-shadow: 0 0 0 3px var(--color-focus-ring); }
        label { font-weight: 600; display: block; margin: 12px 0 4px; }
        .muted { color: var(--color-fg-muted); }
        .loading { display: none; }
        form.is-loading .loading { display: inline; }
    </style>
    @stack('head')
</head>
<body class="bg-canvas font-sans text-sm text-fg antialiased @yield('body-class')">
    <header class="border-b border-header rpg:border-frame bg-header">
        <nav class="mx-auto flex min-h-16 max-w-7xl flex-wrap items-center gap-x-6 gap-y-2 px-5 py-2">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-header-fg">
                <span aria-hidden="true" class="grid size-7 place-items-center rounded-lg bg-brand font-mono text-xs font-bold text-brand-ink">&lt;/&gt;</span>
                <span class="font-display text-[17px] font-bold tracking-tight">{{ config('app.name') }}</span>
            </a>
            <div class="flex flex-wrap items-center gap-1 text-sm">
                @foreach ($navigation['main'] as $link)
                    @php($active = str_starts_with(request()->url().'/', rtrim($link['url'], '/').'/'))
                    <a href="{{ $link['url'] }}" @if ($active) aria-current="page" @endif
                       class="rounded-lg px-3 py-2 transition-colors {{ $active ? 'bg-header-active text-header-fg shadow-[inset_0_-2px_0_var(--color-brand)]' : 'text-header-fg-muted hover:text-header-fg' }}">{{ $link['label'] }}</a>
                @endforeach
                <details class="relative">
                    <summary class="cursor-pointer list-none rounded-lg px-3 py-2 text-header-fg-muted hover:text-header-fg">Mais ▾</summary>
                    <div class="absolute left-0 z-30 mt-1 w-48 rounded-xl border border-border bg-surface p-1 shadow-raised">
                        @foreach ($navigation['more'] as $link)
                            <a href="{{ $link['url'] }}" class="block rounded-lg px-3 py-2 text-fg hover:bg-surface-subtle">{{ $link['label'] }}</a>
                        @endforeach
                    </div>
                </details>
            </div>
            <a href="{{ $player['profileUrl'] }}" class="ml-auto flex items-center gap-3 text-header-fg">
                <span class="w-32 text-xs">
                    <span class="mb-1 block font-mono text-header-fg-muted">
                        @if ($player['theme'] === 'rpg'){{ $player['xp']['balance'] }}/{{ $player['xp']['size'] }} XP @else{{ $player['xp']['percent'] }}% do nível @endif
                    </span>
                    <span class="block h-1.5 overflow-hidden rounded-full bg-header-track">
                        <span class="block h-full rounded-full" style="width: {{ $player['xp']['percent'] }}%; background: var(--theme-bar, var(--color-brand))"></span>
                    </span>
                </span>
                <span class="text-right leading-tight">
                    <span class="block text-[13px] font-semibold">{{ $player['name'] }}</span>
                    <span class="block text-xs text-header-fg-muted rpg:font-display rpg:text-brand">{{ $player['title']['name'] }} · {{ $player['level'] }}</span>
                </span>
            </a>
        </nav>
    </header>
    <main class="mx-auto max-w-7xl px-5 py-7">
        @if ($player['justMovedUp'])
            <div class="alert success">Novo título: <strong>{{ $player['title']['name'] }}</strong>.</div>
        @endif
        @if (session('status'))
            <div class="alert">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="alert error">{{ session('error') }}</div>
        @endif

        @yield('content')
    </main>
    <script>
        // Generating with the LLM takes a while: show it and avoid double submits.
        document.querySelectorAll('form[data-loading]').forEach((form) => {
            form.addEventListener('submit', () => {
                form.classList.add('is-loading');
                // Disabled after the browser collects the form data, so the clicked button's value is still sent.
                setTimeout(() => form.querySelectorAll('button').forEach((button) => button.disabled = true));
            });
        });
    </script>
</body>
</html>
