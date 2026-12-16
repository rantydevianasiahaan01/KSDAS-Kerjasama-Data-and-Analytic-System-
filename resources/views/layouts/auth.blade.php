<!DOCTYPE html>
<html lang="en" dir="ltr" data-bs-theme="light" data-color-theme="Blue_Theme" data-layout="vertical">

<head>
    <!-- Required meta tags -->
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="description" content="KSDAS — Kerjasama Data Analytics System Institut Teknologi Del" />

    <!-- Favicon icon-->
    <link rel="icon" type="image/avif" href="/images/ksdas/logo-del-sm.avif" />
    <link rel="alternate icon" type="image/webp" href="/images/ksdas/logo-del-sm.webp" />
    <link rel="shortcut icon" href="/favicon.ico" />

    <!-- Core Css -->
    <link rel="stylesheet" href="/assets/css/styles.css" />

    @livewireStyles

    <title>{{ config('app.name') }} - @yield('title')</title>
</head>

<body>
    <!-- Preloader -->
    <div class="preloader">
        <picture>
            <source type="image/avif" srcset="/img/logo-dark-sm.avif" />
            <source type="image/webp" srcset="/img/logo-dark-sm.webp" />
            <img src="/img/logo-dark.png" alt="loader" class="lds-ripple img-fluid" width="76" height="76" style="height: 76px; width: 76px;" />
        </picture>
    </div>
    <div id="main-wrapper" class="auth-customizer-none">
        <div
            class="position-relative overflow-hidden radial-gradient min-vh-100 w-100 d-flex align-items-center justify-content-center">
            <div class="d-flex align-items-center justify-content-center w-100">
                <div class="row justify-content-center w-100">
                    <div class="col-md-8 col-lg-6 col-xxl-3 auth-card">
                        <div class="card mb-0">
                            @yield('content')
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="dark-transparent sidebartoggler"></div>
    <!-- Import Js Files -->
    <script src="/assets/libs/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/assets/libs/simplebar/dist/simplebar.min.js"></script>
    <script src="/assets/js/theme/app.init.js"></script>
    <script src="/assets/js/theme/theme.js"></script>
    <script src="/assets/js/theme/app.min.js"></script>
    <script src="/scripts/custom.js"></script>

    @livewireScripts
    @yield('others-js')

</body>

</html>
