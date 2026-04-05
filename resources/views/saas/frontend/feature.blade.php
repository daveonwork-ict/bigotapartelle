@extends('layouts.app')

@section('content')
    <div class="container py-5">
        <section class="public-page-hero p-4 p-lg-5 mb-4">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <span class="section-mini-title">{{ __('Platform Features') }}</span>
                    <h1 class="display-6 fw-bold text-dark mt-3 mb-3">{{ __('Designed to make property discovery easier') }}</h1>
                    <p class="text-muted mb-0">
                        {{ __('Everything a visitor needs to browse listings, compare spaces, and send inquiries with confidence.') }}
                    </p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="{{ route('listings') }}" class="theme-btn py-12 px-24 me-2">{{ __('Browse Listings') }}</a>
                    <a href="{{ route('login') }}" class="theme-btn-back py-12 px-24">{{ __('Login') }}</a>
                </div>
            </div>
        </section>

        <section class="mb-5">
            <div class="row g-4">
                @forelse ($advanceFeature as $item)
                    <div class="col-md-6 col-xl-4">
                        <div class="public-info-card p-4 h-100">
                            <div class="feature-number-badge mb-3">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</div>
                            <h5>{{ $item->title }}</h5>
                            <p class="text-muted mb-0">{{ $item->summary }}</p>
                        </div>
                    </div>
                @empty
                    <div class="col-md-6 col-xl-4">
                        <div class="public-info-card p-4 h-100">
                            <div class="feature-number-badge mb-3">01</div>
                            <h5>{{ __('Visitor-friendly browsing') }}</h5>
                            <p class="text-muted mb-0">{{ __('Quickly explore published properties with a modern and organized interface.') }}</p>
                        </div>
                    </div>
                    <div class="col-md-6 col-xl-4">
                        <div class="public-info-card p-4 h-100">
                            <div class="feature-number-badge mb-3">02</div>
                            <h5>{{ __('Detailed property pages') }}</h5>
                            <p class="text-muted mb-0">{{ __('View room info, pricing, amenities, and nearby details in one place.') }}</p>
                        </div>
                    </div>
                    <div class="col-md-6 col-xl-4">
                        <div class="public-info-card p-4 h-100">
                            <div class="feature-number-badge mb-3">03</div>
                            <h5>{{ __('Fast inquiries') }}</h5>
                            <p class="text-muted mb-0">{{ __('Visitors can send a message directly from the listing page to express interest.') }}</p>
                        </div>
                    </div>
                @endforelse
            </div>
        </section>

        @if ($faqs->count())
            <section>
                <div class="mb-3">
                    <span class="section-mini-title">{{ __('Help Center') }}</span>
                    <h2 class="mb-0 mt-2">{{ __('Common Questions') }}</h2>
                </div>
                <div class="accordion clean-accordion" id="featureFaqAccordion">
                    @foreach ($faqs as $faq)
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="featureFaqHeading{{ $faq->id }}">
                                <button class="accordion-button {{ $loop->first ? '' : 'collapsed' }}" type="button"
                                    data-bs-toggle="collapse" data-bs-target="#featureFaqCollapse{{ $faq->id }}">
                                    {{ $faq->question }}
                                </button>
                            </h2>
                            <div id="featureFaqCollapse{{ $faq->id }}" class="accordion-collapse collapse {{ $loop->first ? 'show' : '' }}" data-bs-parent="#featureFaqAccordion">
                                <div class="accordion-body">{!! $faq->answer !!}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection

@push('style')
    <style>
        .public-page-hero,
        .public-info-card,
        .clean-accordion .accordion-item {
            background: #fff;
            border-radius: 24px;
            border: 1px solid rgba(54, 134, 252, 0.10);
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.06);
        }

        .public-page-hero {
            background: linear-gradient(135deg, rgba(54, 134, 252, 0.08), rgba(130, 83, 251, 0.05), #ffffff);
        }

        .feature-number-badge {
            width: 44px;
            height: 44px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background: rgba(54, 134, 252, 0.10);
            color: var(--primary-color);
            font-weight: 700;
        }

        .clean-accordion {
            display: grid;
            gap: 14px;
        }

        .clean-accordion .accordion-item {
            overflow: hidden;
        }
    </style>
@endpush
