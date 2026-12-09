<!DOCTYPE html>
{{-- The theme is set here too, so the first paint already has its colors (AppLayout keeps it in step afterwards). --}}
<html lang="pt-BR" data-theme="{{ $page['props']['player']['theme'] ?? 'neutral' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name') }}</title>

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx'])
        @inertiaHead
    </head>
    <body class="bg-canvas font-sans text-sm text-fg antialiased">
        @inertia
    </body>
</html>
