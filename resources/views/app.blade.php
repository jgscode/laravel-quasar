<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    {{-- Read by the SPA (resources/ts/layouts/MainLayout.vue). --}}
    <meta name="application-name" content="{{ config('app.name') }}">
    <title>{{ config('app.name') }}</title>
    {{-- Sets the theme before the first paint (mirrors resources/ts/themes.ts) to avoid a flash. --}}
    <script>
        (function () {
            var t = localStorage.getItem('theme');
            var dark = matchMedia('(prefers-color-scheme: dark)').matches;
            if (t === 'auto') {
                t = dark ? 'code' : 'light';
            } else if (!/^(light|black|blue|pale|code)$/.test(t)) {
                // No choice yet: the default theme ("Escuro"), or the old dark switch if it was set.
                t = localStorage.getItem('dark') === 'false' ? 'light' : 'code';
            }
            document.documentElement.dataset.theme = t;
        })();
    </script>
    @vite('resources/ts/app.ts')
</head>
<body>
    <div id="app"></div>
</body>
</html>
