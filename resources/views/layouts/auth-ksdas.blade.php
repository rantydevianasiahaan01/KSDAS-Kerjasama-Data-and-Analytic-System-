<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="shortcut icon" type="image/png" href="/img/logo-dark.png" />
    <title>{{ config('app.name') }} - @yield('title')</title>

    {{-- Pasang tema sebelum render agar tidak berkedip: pilihan tersimpan > preferensi sistem > light --}}
    <script>
        (function() {
            var theme = null;
            try {
                theme = localStorage.getItem('ksdas-theme');
            } catch (e) {}
            if (theme !== 'light' && theme !== 'dark') {
                theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            document.documentElement.classList.toggle('dark', theme === 'dark');
        })();
    </script>

    @vite(['resources/css/app.css'])
    @livewireStyles
    <style>[x-cloak] { display: none !important; }</style>
</head>

<body>
    @yield('content')

    <script>
        function showPreloader() {}
        function hidePreloader() {}
    </script>
    @livewireScripts
    @yield('others-js')
</body>

</html>
