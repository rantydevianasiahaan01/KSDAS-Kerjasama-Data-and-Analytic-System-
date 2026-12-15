<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="description" content="{{ $description ?? 'Peta Sebaran Kemitraan Aktif Nasional dan Internasional Kerjasama Data Analytics System (KSDAS) Institut Teknologi Del.' }}" />
    <link rel="icon" type="image/avif" href="/images/ksdas/logo-del-sm.avif" />
    <link rel="alternate icon" type="image/webp" href="/images/ksdas/logo-del-sm.webp" />
    <link rel="shortcut icon" href="/favicon.ico" />
    <link rel="preconnect" href="https://tile.openstreetmap.org" crossorigin />
    <title>{{ $title ?? config('app.name', 'Peta Kemitraan Aktif Nasional') }}</title>
    @livewireStyles
    @stack('styles')
</head>
<body style="margin:0; padding:24px; background:#f8fafc; font-family:system-ui,-apple-system,sans-serif;">
    <main>
        {{ $slot }}
    </main>
    @livewireScripts
    @stack('scripts')
</body>
</html>
