<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Treino') - {{ config('app.name') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, sans-serif; background: #f6f8fa; color: #1f2328; line-height: 1.5; }
        header { background: #24292f; color: #fff; padding: 12px 24px; display: flex; flex-wrap: wrap; gap: 8px 24px; align-items: center; }
        header a { color: #fff; text-decoration: none; }
        header strong a { font-size: 18px; }
        main { max-width: 1000px; margin: 24px auto; padding: 0 24px; }
        .card { background: #fff; border: 1px solid #d0d7de; border-radius: 6px; padding: 16px 20px; margin-bottom: 16px; }
        .button { display: inline-block; background: #1f883d; color: #fff; border: 0; border-radius: 6px; padding: 8px 16px; font-size: 14px; cursor: pointer; text-decoration: none; }
        .button.secondary { background: #f6f8fa; color: #1f2328; border: 1px solid #d0d7de; }
        .button.danger { background: #cf222e; }
        .alert { padding: 12px 16px; border-radius: 6px; margin-bottom: 16px; }
        .alert.error { background: #ffebe9; border: 1px solid #ff8182; }
        .alert.success { background: #dafbe1; border: 1px solid #4ac26b; }
        .code { font-family: ui-monospace, Consolas, monospace; font-size: 13px; background: #fff; border: 1px solid #d0d7de; border-radius: 6px; overflow-x: auto; }
        .code table { border-collapse: collapse; width: 100%; }
        .code td { padding: 0 12px; white-space: pre; vertical-align: top; }
        .code td.line-number { width: 1%; text-align: right; color: #6e7781; user-select: none; border-right: 1px solid #d0d7de; }
        .code tr.highlight td { background: #fff8c5; }
        .code-editor { width: 100%; font-family: ui-monospace, Consolas, monospace; font-size: 13px; tab-size: 4; white-space: pre; }
        .chat-message { background: #f6f8fa; border: 1px solid #d0d7de; border-radius: 12px; padding: 10px 14px; max-width: 760px; }
        .steps { border-collapse: collapse; width: 100%; font-size: 13px; margin: 8px 0; }
        .steps th, .steps td { border: 1px solid #d0d7de; padding: 4px 8px; text-align: left; vertical-align: top; }
        .steps tr.highlight td { background: #fff8c5; }
        pre.inline { font-family: ui-monospace, Consolas, monospace; background: #f6f8fa; border: 1px solid #d0d7de; border-radius: 6px; padding: 8px 12px; white-space: pre-wrap; margin: 4px 0; }
        input[type=text], input[type=number], textarea { font: inherit; padding: 6px 10px; border: 1px solid #d0d7de; border-radius: 6px; width: 100%; }
        label { font-weight: 600; display: block; margin: 8px 0 4px; }
        .muted { color: #656d76; }
        .loading { display: none; }
        form.is-loading .loading { display: inline; }
        @media (max-width: 640px) { header { padding: 12px 16px; } main { padding: 0 16px; } }
        /* Pages that set the "supports-dark" body class follow the system dark theme. */
        @media (prefers-color-scheme: dark) {
            body.supports-dark { background: #0d1117; color: #e6edf3; }
            body.supports-dark .card { background: #161b22; border-color: #30363d; }
            body.supports-dark .muted { color: #8d96a0; }
            body.supports-dark a:not(.button) { color: #58a6ff; }
            body.supports-dark .button.secondary { background: #21262d; color: #e6edf3; border-color: #30363d; }
            body.supports-dark input[type=text], body.supports-dark input[type=date], body.supports-dark select { background: #0d1117; color: #e6edf3; border-color: #30363d; }
            body.supports-dark .alert { border-color: #30363d; }
        }
    </style>
    @stack('head')
</head>
<body class="@yield('body-class')">
    <header>
        <strong><a href="{{ route('home') }}">{{ config('app.name') }}</a></strong>
        <a href="{{ route('dashboard') }}">Dashboard</a>
        <a href="{{ route('profile.show') }}">Perfil</a>
        <a href="{{ route('reading.index') }}">Leitura</a>
        <a href="{{ route('pull-requests.index') }}">Review</a>
        <a href="{{ route('mistakes.index') }}">Meus erros</a>
        <a href="{{ route('reports.index') }}">Relatórios</a>
        <a href="{{ route('audits.index') }}">Auditoria</a>
        <a href="{{ route('level-exams.index') }}">Prova de nível</a>
        <a href="{{ route('placement.index') }}">Nivelamento</a>
        <a href="{{ route('settings.edit') }}">Configurações</a>
    </header>
    <main>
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
