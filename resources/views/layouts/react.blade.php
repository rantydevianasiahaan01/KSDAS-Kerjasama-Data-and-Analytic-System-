<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="shortcut icon" type="image/png" href="/img/logo-dark.png" />
    <title>{{ config('app.name') }} - @yield('title')</title>

    {{-- Mode gelap dihapus: selalu tema terang. Bersihkan pilihan lama yang tersimpan. --}}
    <script>
        try { localStorage.removeItem('ksdas-theme'); } catch (e) {}
    </script>

    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/app.jsx'])
    @livewireStyles
</head>

<body>
    @yield('content')

    @livewireScripts
</body>

</html>
