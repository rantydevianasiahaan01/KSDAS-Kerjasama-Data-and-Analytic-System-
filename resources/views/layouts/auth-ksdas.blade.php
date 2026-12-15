<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="description" content="@yield('description', 'KSDAS — Masuk ke Sistem Informasi Manajemen dan Analitik Data Kerjasama Institut Teknologi Del.')" />
    <link rel="icon" type="image/avif" href="/images/ksdas/logo-del-sm.avif" />
    <link rel="alternate icon" type="image/webp" href="/images/ksdas/logo-del-sm.webp" />
    <link rel="shortcut icon" href="/favicon.ico" />
    <title>{{ config('app.name') }} - @yield('title')</title>
    {!! \App\Support\VitePreload::fontPreloads() !!}
    @yield('head')

    @include('partials.theme')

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
