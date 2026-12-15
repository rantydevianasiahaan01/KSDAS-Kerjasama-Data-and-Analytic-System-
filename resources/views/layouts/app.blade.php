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

    {{-- SweetAlert2 --}}
    <link rel="stylesheet" href="/assets/vendor/node_modules/sweetalert2/dist/sweetalert2.min.css" />

    <link rel="stylesheet" href="/styles/custom.css" />

    @livewireStyles

    <title>{{ config('app.name') }} - @yield('title')</title>
    <!-- Owl Carousel  -->
    <link rel="stylesheet" href="/assets/libs/owl.carousel/dist/assets/owl.carousel.min.css" />

    @yield('others-css')
    <style>
        .no-hover:hover {
            color: #2a3547 !important;
            text-decoration: none !important;
        }

        .no-hover {
            color: #2a3547 !important;
            text-decoration: none !important;
        }

        .scroll-top {
            position: fixed;
            bottom: 20px;
            right: 20px;
            display: none;
            /* awalnya disembunyikan */
            z-index: 1050;
        }
    </style>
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
    <div id="main-wrapper">
        <!-- Sidebar Start -->
        <aside class="left-sidebar with-vertical" style="z-index: 1040;">
            <div>
                <!-- ---------------------------------- -->
                <!-- Start Vertical Layout Sidebar -->
                <!-- ---------------------------------- -->
                <div class="brand-logo d-flex align-items-center justify-content-between">
                    <a href="{{ route('app.beranda') }}" class="text-nowrap logo-img">
                        <picture>
                            <source type="image/avif" srcset="/img/logo-dark-text-sm.avif" />
                            <source type="image/webp" srcset="/img/logo-dark-text-sm.webp" />
                            <img src="/img/logo-dark-text.png" class="dark-logo" width="170" height="45" style="height: 45px;" alt="Logo-Dark" />
                        </picture>
                        <picture>
                            <source type="image/avif" srcset="/img/logo-light-text-sm.avif" />
                            <source type="image/webp" srcset="/img/logo-light-text-sm.webp" />
                            <img src="/img/logo-light-text.png" class="light-logo" width="170" height="45" style="height: 45px;" alt="Logo-light" />
                        </picture>
                    </a>
                    <a href="javascript:void(0)"
                        class="sidebartoggler ms-auto text-decoration-none fs-5 d-block d-xl-none">
                        <x-ti-icon name="x" />
                    </a>
                </div>

                @include('components.nav')



                {{-- <div class="fixed-profile p-3 mx-4 mb-2 bg-secondary-subtle rounded mt-3">
                    <div class="text-center">
                        <button onclick="backToTop()" class="btn btn-sm btn-outline-primary">
                            <i class="ti ti-arrow-up"></i>
                            Back to Top
                        </button>
                    </div>
                </div> --}}

                <!-- ---------------------------------- -->
                <!-- Start Vertical Layout Sidebar -->
                <!-- ---------------------------------- -->
            </div>
        </aside>
        <!--  Sidebar End -->
        <div class="page-wrapper">
            <!--  Header Start -->
            <header class="topbar">
                <div class="with-vertical"><!-- ---------------------------------- -->
                    <!-- Start Vertical Layout Header -->
                    <!-- ---------------------------------- -->
                    <nav class="navbar navbar-expand-lg p-0">
                        <ul class="navbar-nav">
                            <li class="nav-item nav-icon-hover-bg rounded-circle ms-n2">
                                <a class="nav-link sidebartoggler" id="headerCollapse" href="javascript:void(0)">
                                    <x-ti-icon name="menu-2" />
                                </a>
                            </li>

                        </ul>

                        <ul class="navbar-nav quick-links d-none d-lg-flex align-items-center">
                        </ul>

                        <div class="d-block d-lg-none py-4">
                            <a href="{{ route('app.beranda') }}" class="text-nowrap logo-img">
                                <img src="/img/logo-dark-text.png" class="dark-logo" style="height: 36px;"
                                    alt="Logo-Dark" />
                                <img src="/img/logo-light-text.png" class="light-logo" style="height: 36px;"
                                    alt="Logo-light" />
                            </a>
                        </div>
                        <a class="navbar-toggler nav-icon-hover-bg rounded-circle p-0 mx-0 border-0"
                            href="javascript:void(0)" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                            aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                            <x-ti-icon name="dots" class="fs-7" />
                        </a>
                        <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
                            <div class="d-flex align-items-center justify-content-between">
                                <a href="javascript:void(0)"
                                    class="nav-link nav-icon-hover-bg rounded-circle mx-0 ms-n1 d-flex d-lg-none align-items-center justify-content-center"
                                    type="button" data-bs-toggle="offcanvas" data-bs-target="#mobilenavbar"
                                    aria-controls="offcanvasWithBothOptions">
                                    <x-ti-icon name="align-justified" class="fs-7" />
                                </a>
                                <ul class="navbar-nav flex-row ms-auto align-items-center justify-content-center">
                                    <li class="nav-item nav-icon-hover-bg rounded-circle">
                                        <a class="nav-link moon dark-layout" href="javascript:void(0)">
                                            <x-ti-icon name="moon" class="moon" />
                                        </a>
                                        <a class="nav-link sun light-layout" href="javascript:void(0)">
                                            <x-ti-icon name="sun" class="sun" />
                                        </a>
                                    </li>

                                    <!-- ------------------------------- -->
                                    <!-- start profile Dropdown -->
                                    <!-- ------------------------------- -->
                                    <li class="nav-item dropdown">
                                        <a class="nav-link pe-0" href="javascript:void(0)" id="drop1"
                                            aria-expanded="false">
                                            <div class="d-flex align-items-center">
                                                <div class="user-profile-img">
                                                    <img src="{{ $auth->photo }}" class="rounded-circle"
                                                        width="35" height="35" alt="img" />
                                                </div>
                                            </div>
                                        </a>
                                        <div class="dropdown-menu content-dd dropdown-menu-end dropdown-menu-animate-up"
                                            aria-labelledby="drop1">
                                            <div class="profile-dropdown position-relative" data-simplebar>
                                                <div class="py-3 px-7 pb-0">
                                                    <h5 class="mb-0 fs-5 fw-semibold">User Profile</h5>
                                                </div>
                                                <div class="d-flex align-items-center py-9 mx-7 border-bottom">
                                                    <img src="{{ $auth->photo }}" class="rounded-circle"
                                                        width="80" height="80" alt="img" />
                                                    <div class="ms-3">
                                                        <h5 class="mb-1 fs-3">{{ $auth->name }}</h5>
                                                        <span class="mb-1 d-block">{{ $auth->alias }}</span>
                                                        <p class="mb-0 d-flex align-items-center gap-1">
                                                            <x-ti-icon name="tag" class="fs-4" />
                                                            {{ $auth->username }}
                                                        </p>
                                                    </div>
                                                </div>
                                                <div class="message-body">
                                                    <a href="{{ route('app.profile') }}"
                                                        class="py-8 px-7 mt-8 d-flex align-items-center no-hover">
                                                        <span
                                                            class="d-flex align-items-center justify-content-center text-bg-light rounded-1 p-6">
                                                            <x-ti-icon name="settings" style="font-size: 18px;" />
                                                        </span>
                                                        <div class="w-100 ps-2">
                                                            <h6 class="fs-3 mb-1 fw-semibold lh-base no-hover">
                                                                Pengaturan Akun
                                                            </h6>
                                                        </div>
                                                    </a>
                                                </div>
                                                <div class="d-grid py-4 px-7 pt-8">
                                                    <button onclick="onLogout()" class="btn btn-outline-primary">
                                                        Log Out
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </li>
                                    <!-- ------------------------------- -->
                                    <!-- end profile Dropdown -->
                                    <!-- ------------------------------- -->
                                </ul>
                            </div>
                        </div>
                    </nav>
                    <!-- ---------------------------------- -->
                    <!-- End Vertical Layout Header -->
                    <!-- ---------------------------------- -->

                    <!-- ------------------------------- -->
                    <!-- apps Dropdown in Small screen -->
                    <!-- ------------------------------- -->
                    <!--  Mobilenavbar -->
                    <div class="offcanvas offcanvas-start" data-bs-scroll="true" tabindex="-1" id="mobilenavbar"
                        aria-labelledby="offcanvasWithBothOptionsLabel">
                        <nav class="sidebar-nav scroll-sidebar">
                            <div class="offcanvas-header justify-content-between">
                                <img src="/img/logo-dark.png" alt="img" class="img-fluid"
                                    style="height: 36px;" />
                                <button type="button" class="btn-close" data-bs-dismiss="offcanvas"
                                    aria-label="Close"></button>
                            </div>
                            <div class="offcanvas-body h-n80" data-simplebar="" data-simplebar>
                                <ul id="sidebarnav">

                                </ul>
                            </div>
                        </nav>
                    </div>
                </div>
            </header>
            <!--  Header End -->

            <div class="body-wrapper">
                <div class="container">
                    @yield('content')
                </div>
            </div>


            <script>
                function handleColorTheme(e) {
                    document.documentElement.setAttribute("data-color-theme", e);
                }
            </script>

        </div>

    </div>
    <div class="dark-transparent sidebartoggler"></div>

    <div id="btnScrollTop" class="scroll-top">
        <button class="btn btn-sm btn-outline-info">
            <x-ti-icon name="chevron-up" />
        </button>
    </div>

    {{-- Scripts --}}
    <script src="/assets/js/vendor.min.js"></script>
    <!-- Import Js Files -->
    <script src="/assets/libs/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/assets/libs/simplebar/dist/simplebar.min.js"></script>
    <script src="/assets/js/theme/app.init.js"></script>
    <script src="/assets/js/theme/theme.js"></script>
    <script src="/assets/js/theme/app.min.js"></script>
    <script src="/assets/js/theme/sidebarmenu.js"></script>

    {{-- SweetAlert2 --}}
    <script src="/assets/vendor/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
    {{-- SortableJS --}}
    <script src="/assets/vendor/node_modules/sortablejs/Sortable.min.js"></script>


    @livewireScripts
    <script src="/scripts/custom.js"></script>
    @yield('others-js')

    <script>
        document.addEventListener("livewire:initialized", () => {
            hidePreloader();

            Livewire.on("reloadPage", (data) => {
                window.location.reload();
            });

            function raiseSwalAboveModal() {
                const container = document.querySelector('.swal2-container');
                if (container) {
                    container.style.zIndex = '20000';
                }
            }

            Livewire.on('showSuccessAlert', (data) => {
                const message = data && typeof data === 'object' ? (data.message || '') : '';
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil Melakukan Tindakan',
                    text: message,
                    confirmButtonColor: '#556ee6',
                    heightAuto: false,
                    didOpen: raiseSwalAboveModal,
                });
            });

            Livewire.on('showErrorsAlert', (data) => {
                const message = data && typeof data === 'object' ? (data.message || '') : '';
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal Melakukan Tindakan',
                    text: message,
                    confirmButtonColor: '#556ee6',
                    heightAuto: false,
                    didOpen: raiseSwalAboveModal,
                });
            });

            Livewire.on('openNewTab', (data) => {
                window.open(data.url, '_blank');
            });
        });

        function backToTop() {
            window.scrollTo({
                top: 0,
                behavior: "smooth"
            });
        }

        document.addEventListener('DOMContentLoaded', () => {
            const btn = document.getElementById('btnScrollTop');

            window.addEventListener('scroll', () => {
                if (window.scrollY > 200) {
                    btn.style.display = 'block';
                } else {
                    btn.style.display = 'none';
                }
            });

            btn.addEventListener('click', () => {
                window.scrollTo({
                    top: 0,
                    behavior: 'smooth'
                });
            });
        });
    </script>
</body>

</html>
