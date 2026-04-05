<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    @if (isset($_SERVER['HTTPS']))
        <meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests" />
    @endif
    <meta name="title" content="{{ getOption('app_name') }}">
    <meta name="description" content="{{ getOption('meta_description') }}">
    <meta name="keywords" content="{{ getOption('meta_keyword') }}">
    <meta name="author" content="{{ getOption('meta_author') }}">

    <meta property="og:type" content="Property">
    <meta property="og:title" content="{{ getOption('app_name') }}">
    <meta property="og:description" content="{{ getOption('meta_description') }}">
    <meta property="og:image" content="{{ getSettingImage('app_logo') }}">

    <meta name="twitter:card" content="{{ getOption('app_name') }}">
    <meta name="twitter:title" content="{{ getOption('app_name') }}">
    <meta name="twitter:description" content="{{ getOption('meta_description') }}">
    <meta name="twitter:image" content="{{ getSettingImage('app_logo') }}">

    <meta name="msapplication-TileImage" content="assets/img/logo.png">

    <meta name="msapplication-TileColor" content="#F8F8F8">
    <meta name="theme-color" content="#3686FC">

    <title>@stack('title' ?? '') {{ getOption('app_name') }}</title>

    <link href="{{ asset('assets/libs/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('/') }}assets/libs/jquery-ui/jquery-ui.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('/') }}assets/css/animate.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('/') }}assets/libs/owl-carousel/owl.carousel.min.css">
    <link rel="stylesheet" href="{{ asset('/') }}assets/libs/owl-carousel/owl.theme.default.min.css">

    <link rel="stylesheet" href="{{ asset('/') }}assets/libs/venobox/venobox.min.css">

    <link href="{{ asset('/') }}assets/css/icons.min.css" rel="stylesheet">
    <link href="{{ asset('/') }}assets/css/style.css" rel="stylesheet">

    <link href="{{ asset('/') }}assets/css/extra-style.css" rel="stylesheet">

    <!-- RTL Style Start -->
    @if (selectedLanguage()->rtl == 1)
        <link href="{{ asset('/') }}assets/css/rtl-style.css" rel="stylesheet">
    @endif
    <!-- RTL Style End -->

    <link rel="stylesheet" href="{{ asset('/') }}assets/css/responsive.css">

    <!-- FAVICONS -->
    <link rel="icon" href="{{ getSettingImage('app_fav_icon') }}.png" type="image/png" sizes="16x16">
    <link rel="shortcut icon" href="{{ getSettingImage('app_fav_icon') }}" type="image/x-icon">
    <link rel="shortcut icon" href="{{ getSettingImage('app_fav_icon') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/toastr.min.css') }}">
    @stack('style')
    <style>
        :root {
            @if (getOption('website_color_mode', 0) == ACTIVE)
                --primary-color: {{ getOption('website_primary_color', '#3686FC') }};
                --secondary-color: {{ getOption('website_secondary_color', '#8253FB') }};
                --button-primary-color: {{ getOption('button_primary_color', '#3686FC') }};
                --button-hover-color: {{ getOption('button_hover_color', '#0063E6') }};
            @else
                --primary-color: #3686FC;
                --secondary-color: #8253FB;
                --button-primary-color: #3686FC;
                --button-hover-color: #0063E6;
            @endif
        }

        body {
            background: #f8fbff;
        }

        .public-site-header {
            position: sticky;
            top: 0;
            z-index: 1030;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(54, 134, 252, 0.10);
        }

        .public-brand-badge {
            width: 42px;
            height: 42px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: #fff;
            font-weight: 700;
            box-shadow: 0 10px 24px rgba(54, 134, 252, 0.18);
        }

        .public-nav-link {
            color: #0f172a;
            font-weight: 500;
            text-decoration: none;
        }

        .public-nav-link:hover,
        .public-nav-link.active {
            color: var(--primary-color);
        }

        .public-footer {
            background: #0f172a;
            color: #e2e8f0;
        }

        .public-footer a {
            color: #cbd5e1;
            text-decoration: none;
        }

        .public-footer a:hover {
            color: #fff;
        }
    </style>
</head>

<body class="{{ selectedLanguage()->rtl == 1 ? 'direction-rtl' : 'direction-ltr' }}">
    @if (getOption('app_preloader_status') == 1)
        <div id="preloader">
            <div id="preloaderInner"><img src="{{ getSettingImage('app_preloader') }}" alt="img"></div>
        </div>
    @endif

    <header class="public-site-header">
        <div class="container py-3">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <a href="{{ route('frontend') }}" class="text-decoration-none d-flex align-items-center gap-2">
                    <span class="public-brand-badge">BA</span>
                    <div>
                        <div class="fw-bold text-dark">{{ getOption('app_name', 'Bigot Apartelle') }}</div>
                        <small class="text-muted">{{ __('Visitor Property Portal') }}</small>
                    </div>
                </a>

                <nav class="d-flex align-items-center flex-wrap gap-3 gap-lg-4">
                    <a href="{{ route('frontend') }}" class="public-nav-link {{ request()->routeIs('frontend') ? 'active' : '' }}">{{ __('Home') }}</a>
                    <a href="{{ route('listings') }}" class="public-nav-link {{ request()->routeIs('listings') || request()->routeIs('listing.details') ? 'active' : '' }}">{{ __('Properties') }}</a>
                    <a href="{{ route('about-us') }}" class="public-nav-link {{ request()->routeIs('about-us') ? 'active' : '' }}">{{ __('About') }}</a>
                    <a href="{{ route('blog-list') }}" class="public-nav-link {{ request()->routeIs('blog-list') || request()->routeIs('blog-details') ? 'active' : '' }}">{{ __('Blog') }}</a>
                    <a href="{{ route('contact-us') }}" class="public-nav-link {{ request()->routeIs('contact-us') ? 'active' : '' }}">{{ __('Contact') }}</a>
                    <a href="{{ route('login') }}" class="theme-btn py-12 px-20">{{ __('Login') }}</a>
                </nav>
            </div>
        </div>
    </header>

    @yield('content')

    <footer class="public-footer mt-5">
        <div class="container py-5">
            <div class="row g-4">
                <div class="col-lg-5">
                    <h4 class="text-white mb-2">{{ getOption('app_name', 'Bigot Apartelle') }}</h4>
                    <p class="mb-0 text-light-emphasis">
                        {{ __('A cleaner visitor experience for checking Gerona, Abagon, and other available apartelle listings online.') }}
                    </p>
                </div>
                <div class="col-lg-3">
                    <h6 class="text-white mb-3">{{ __('Quick Links') }}</h6>
                    <div class="d-flex flex-column gap-2">
                        <a href="{{ route('frontend') }}">{{ __('Home') }}</a>
                        <a href="{{ route('listings') }}">{{ __('Properties') }}</a>
                        <a href="{{ route('about-us') }}">{{ __('About Us') }}</a>
                        <a href="{{ route('login') }}">{{ __('Login') }}</a>
                    </div>
                </div>
                <div class="col-lg-4">
                    <h6 class="text-white mb-3">{{ __('Need access?') }}</h6>
                    <p class="mb-3 text-light-emphasis">{{ __('Owners and admins can sign in to manage listings and landing-page content.') }}</p>
                    <a href="{{ route('login') }}" class="theme-btn py-12 px-20">{{ __('Go to Login') }}</a>
                </div>
            </div>
        </div>
    </footer>

    @if(session('payment_form_html'))
        <div id="virtualPaymentForm" style="display: none;">
            {!! session('payment_form_html') !!}
        </div>
        <script>
            document.addEventListener("DOMContentLoaded", function() {
                // Find the form inside the hidden div and submit it automatically
                var virtualForm = document.getElementById('virtualPaymentForm').querySelector('form');
                if (virtualForm) {
                    virtualForm.submit();
                }
            });
        </script>
    @endif
    <script src="{{ asset('/') }}assets/libs/jquery/jquery-3.6.0.min.js"></script>
    <script src="{{ asset('/') }}assets/libs/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('/') }}assets/libs/jquery-easing/jquery.easing.min.js"></script>
    <script src="{{ asset('/') }}assets/libs/jquery-ui/jquery-ui.min.js"></script>
    <script src="{{ asset('/') }}assets/libs/owl-carousel/owl.carousel.min.js"></script>
    <script src="{{ asset('/') }}assets/libs/venobox/venobox.min.js"></script>
    <script src="{{ asset('/') }}assets/js/iconify.min.js"></script>
    <script src="{{ asset('/') }}assets/libs/metismenu/metisMenu.min.js"></script>
    <script src="{{ asset('/') }}assets/libs/simplebar/simplebar.min.js"></script>

    <script src="{{ asset('/') }}assets/js/custom.js"></script>
    @stack('script')

    <script src="{{ asset('assets/js/toastr.min.js') }}"></script>
    <script>
        toastr.options = {
            "closeButton": false,
            "debug": false,
            "newestOnTop": false,
            "progressBar": false,
            "positionClass": "toast-bottom-right",
            "preventDuplicates": false,
            "onclick": null,
            "showDuration": "300",
            "hideDuration": "1000",
            "timeOut": "5000",
            "extendedTimeOut": "1000",
            "showEasing": "swing",
            "hideEasing": "linear",
            "showMethod": "fadeIn",
            "hideMethod": "fadeOut"
        };
        @if (Session::has('success'))
            toastr.success("{{ session('success') }}");
        @endif
        @if (Session::has('error'))
            toastr.error("{{ session('error') }}");
        @endif
        @if (Session::has('info'))
            toastr.info("{{ session('info') }}");
        @endif
        @if (Session::has('warning'))
            toastr.warning("{{ session('warning') }}");
        @endif
    </script>

    @if (@$errors->any())
        <script>
            "use strict";
            @foreach ($errors->all() as $error)
                toastr.error("{{ $error }}");
            @endforeach
        </script>
    @endif
    <input type="hidden" id="deleteConfirmButtonText" value="{{__('Yes, Delete It!')}}">
    <input type="hidden" id="cancelButtonText" value="{{__('Cancel')}}">
</body>

</html>
