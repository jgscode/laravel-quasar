<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name') }}</title>
    {{-- Sets the theme before the first paint (mirrors resources/ts/themes.ts) to avoid a flash. --}}
    <script>
        (function () {
            var t = localStorage.getItem('theme');
            var dark = matchMedia('(prefers-color-scheme: dark)').matches;
            if (!/^(light|black|blue|pale)$/.test(t)) {
                var legacy = localStorage.getItem('dark');
                t = legacy === 'true' ? 'black' : legacy === 'false' ? 'light' : dark ? 'black' : 'light';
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
