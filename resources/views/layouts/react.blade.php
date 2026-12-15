<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="description" content="@yield('description', 'KSDAS — Sistem Informasi Manajemen dan Analitik Data Kerjasama')" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <link rel="shortcut icon" type="image/webp" href="/images/ksdas/logo-del-sm.webp" />
    <title>{{ config('app.name') }} - @yield('title')</title>

    @include('partials.theme', ['accountTheme' => \App\Support\ThemePreference::forUser(request()->attributes->get('auth'))])

    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/app.jsx'])
    @livewireStyles
</head>

<body>
    @yield('content')

    @livewireScripts
</body>

</html>
