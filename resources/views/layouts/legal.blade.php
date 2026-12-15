<!DOCTYPE html>
<html lang="id" dir="ltr">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="description" content="@yield('description', 'Informasi Kebijakan Privasi dan Ketentuan Layanan Kerjasama Data Analytics System (KSDAS) Institut Teknologi Del.')" />
    <link rel="icon" type="image/avif" href="/images/ksdas/logo-del-sm.avif" />
    <link rel="alternate icon" type="image/webp" href="/images/ksdas/logo-del-sm.webp" />
    <link rel="shortcut icon" href="/favicon.ico" />
    <title>{{ config('app.name') }} - @yield('title')</title>
    {!! \App\Support\VitePreload::fontPreloads() !!}

    @vite(['resources/css/app.css'])
    @yield('others-css')
</head>

<body class="min-h-screen bg-bg font-inter text-fg-body antialiased">
    <div class="mx-auto min-h-screen max-w-5xl px-4 py-8 sm:px-8">
        <header class="rounded-t-tile border border-b-0 border-border-soft bg-surface px-6 pt-8 pb-4 text-center sm:px-10">
            <a href="{{ route('/') }}" class="inline-block rounded-control focus-visible:outline-2 focus-visible:outline-link">
                <picture>
                    <source type="image/avif" srcset="/img/logo-dark-text-sm.avif 428w, /img/logo-dark-text.avif 1934w" sizes="242px" />
                    <source type="image/webp" srcset="/img/logo-dark-text-sm.webp 428w, /img/logo-dark-text.webp 1934w" sizes="242px" />
                    <img src="/img/logo-dark-text.png" alt="Logo SDI Institut Teknologi Del" width="242" height="64" decoding="async" class="mx-auto h-16 w-auto object-contain" />
                </picture>
            </a>

            <nav aria-label="Dokumen Legal" class="mt-6 flex justify-center gap-2 border-b border-divider pb-3">
                <a
                    class="inline-flex min-h-10 items-center rounded-control-sm px-5 py-2 text-[14px] font-semibold transition focus-visible:outline-2 focus-visible:outline-link {{ request()->routeIs('legal.terms') ? 'bg-primary text-on-primary' : 'border border-border-soft bg-surface-muted text-fg hover:bg-surface-selected' }}"
                    href="{{ route('legal.terms') }}"
                    @if (request()->routeIs('legal.terms')) aria-current="page" @endif
                >
                    Terms
                </a>
                <a
                    class="inline-flex min-h-10 items-center rounded-control-sm px-5 py-2 text-[14px] font-semibold transition focus-visible:outline-2 focus-visible:outline-link {{ request()->routeIs('legal.privacy') ? 'bg-primary text-on-primary' : 'border border-border-soft bg-surface-muted text-fg hover:bg-surface-selected' }}"
                    href="{{ route('legal.privacy') }}"
                    @if (request()->routeIs('legal.privacy')) aria-current="page" @endif
                >
                    Privacy
                </a>
            </nav>
        </header>

        <main class="rounded-b-tile border border-t-0 border-border-soft bg-surface px-6 pt-4 pb-10 sm:px-10">
            <div class="prose-legal space-y-6 text-[14px] leading-6 text-fg-body [&_h1]:text-[26px] [&_h1]:font-bold [&_h1]:text-fg [&_h2]:text-[18px] [&_h2]:font-bold [&_h2]:text-fg [&_hr]:my-2.5 [&_hr]:border-divider [&_li]:ml-5 [&_li]:list-disc [&_ul]:space-y-1.5">
                @yield('content')
            </div>
        </main>
    </div>
</body>

</html>
