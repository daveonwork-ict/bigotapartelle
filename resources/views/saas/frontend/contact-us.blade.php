@extends('layouts.app')

@section('content')
    <div class="container py-5">
        <section class="public-page-hero p-4 p-lg-5 mb-4">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <span class="section-mini-title">{{ __('Contact Us') }}</span>
                    <h1 class="display-6 fw-bold text-dark mt-3 mb-3">{{ __('We are here to help with your next stay') }}</h1>
                    <p class="text-muted mb-0">
                        {{ __('Have questions about a property or booking? Reach out using the details below, or open any listing to contact the owner directly.') }}
                    </p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="{{ route('listings') }}" class="theme-btn py-12 px-24">{{ __('Go to Listings') }}</a>
                </div>
            </div>
        </section>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="public-info-card p-4 h-100">
                            <h5>{{ __('Email') }}</h5>
                            <p class="mb-0 text-muted">{{ getOption('app_email', 'info@example.com') }}</p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="public-info-card p-4 h-100">
                            <h5>{{ __('Phone') }}</h5>
                            <p class="mb-0 text-muted">{{ getOption('app_phone', '+63') }}</p>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="public-info-card p-4 h-100">
                            <h5>{{ __('Address') }}</h5>
                            <p class="mb-0 text-muted">{{ getOption('app_address', __('Bigot Apartelle, Philippines')) }}</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="public-info-card p-4 h-100 d-flex flex-column justify-content-between">
                    <div>
                        <h4 class="mb-3">{{ __('Need quick assistance?') }}</h4>
                        <p class="text-muted mb-3">{{ __('Browse the latest published properties, then use the inquiry form on each detail page for the fastest response.') }}</p>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('listings') }}" class="theme-btn py-12 px-24">{{ __('Browse Properties') }}</a>
                        <a href="{{ route('login') }}" class="theme-btn-back py-12 px-24">{{ __('Login') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('style')
    <style>
        .public-page-hero,
        .public-info-card {
            background: #fff;
            border-radius: 24px;
            border: 1px solid rgba(54, 134, 252, 0.10);
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.06);
        }

        .public-page-hero {
            background: linear-gradient(135deg, rgba(54, 134, 252, 0.08), rgba(130, 83, 251, 0.05), #ffffff);
        }
    </style>
@endpush
