<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="shortcut icon" type="image/png" href="/img/logo-dark.png" />
    <title>{{ config('app.name') }} - @yield('title')</title>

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
