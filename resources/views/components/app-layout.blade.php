<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>{{ $title ?? config('app.name', 'ITB National Active Partnership') }}</title>
    @livewireStyles
    @stack('styles')
</head>
<body style="margin:0; padding:24px; background:#f8fafc; font-family:sans-serif;">
    {{ $slot }}
    @livewireScripts
    @stack('scripts')
</body>
</html>
