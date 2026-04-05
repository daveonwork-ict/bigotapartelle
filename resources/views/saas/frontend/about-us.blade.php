@extends('layouts.app')

@section('content')
    <div class="container py-5">
        <section class="public-page-hero p-4 p-lg-5 mb-4">
            <div class="row align-items-center g-4">
                <div class="col-lg-7">
                    <span class="section-mini-title">{{ __('About Bigot Apartelle') }}</span>
                    <h1 class="display-6 fw-bold text-dark mt-3 mb-3">{{ __('A cleaner way to discover your next stay') }}</h1>
                    <p class="text-muted mb-3">
                        {{ __('We help visitors browse real listings, compare spaces, and send inquiries through a simple and professional public website experience.') }}
                    </p>
                    <div class="d-flex flex-wrap gap-2 mt-4">
                        <a href="{{ route('listings') }}" class="theme-btn py-12 px-24">{{ __('Browse Properties') }}</a>
                        <a href="{{ route('contact-us') }}" class="theme-btn-back py-12 px-24">{{ __('Contact Us') }}</a>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="public-info-card p-4">
                        <h5 class="mb-3">{{ __('Why visitors like it') }}</h5>
                        <div class="row g-3 text-center">
                            <div class="col-4">
                                <div class="mini-stat-box">
                                    <strong>{{ $advanceFeature->count() }}</strong>
                                    <span>{{ __('Highlights') }}</span>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="mini-stat-box">
                                    <strong>{{ $testimonials->count() }}</strong>
                                    <span>{{ __('Reviews') }}</span>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="mini-stat-box">
                                    <strong>{{ $faqs->count() }}</strong>
                                    <span>{{ __('FAQs') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="mb-5">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div>
                    <span class="section-mini-title">{{ __('What we offer') }}</span>
                    <h2 class="mb-0 mt-2">{{ __('What makes us different') }}</h2>
                </div>
            </div>

            <div class="row g-4">
                @forelse ($advanceFeature as $item)
                    <div class="col-md-6 col-xl-4">
                        <div class="public-info-card p-4 h-100">
                            <h5>{{ $item->title }}</h5>
                            <p class="text-muted mb-0">{{ $item->summary }}</p>
                        </div>
                    </div>
                @empty
                    <div class="col-md-6 col-xl-4">
                        <div class="public-info-card p-4 h-100">
                            <h5>{{ __('Verified property browsing') }}</h5>
                            <p class="text-muted mb-0">{{ __('Visitors can quickly explore published properties and review important details before inquiring.') }}</p>
                        </div>
                    </div>
                    <div class="col-md-6 col-xl-4">
                        <div class="public-info-card p-4 h-100">
                            <h5>{{ __('Clear listing details') }}</h5>
                            <p class="text-muted mb-0">{{ __('Each property page highlights pricing, rooms, amenities, and nearby information in one place.') }}</p>
                        </div>
                    </div>
                    <div class="col-md-6 col-xl-4">
                        <div class="public-info-card p-4 h-100">
                            <h5>{{ __('Faster inquiries') }}</h5>
                            <p class="text-muted mb-0">{{ __('Built-in inquiry forms help visitors contact owners without a complicated process.') }}</p>
                        </div>
                    </div>
                @endforelse
            </div>
        </section>

        @if ($testimonials->count())
            <section class="mb-5">
                <div class="mb-3">
                    <span class="section-mini-title">{{ __('Feedback') }}</span>
                    <h2 class="mb-0 mt-2">{{ __('Testimonials') }}</h2>
                </div>
                <div class="row g-4">
                    @foreach ($testimonials as $testimonial)
                        <div class="col-md-6 col-xl-4">
                            <div class="public-info-card p-4 h-100">
                                <h5 class="mb-1">{{ $testimonial->name }}</h5>
                                <p class="text-warning mb-2">{{ str_repeat('★', (int) $testimonial->star) }}</p>
                                <p class="text-muted mb-0">{{ $testimonial->comment }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($faqs->count())
            <section>
                <div class="mb-3">
                    <span class="section-mini-title">{{ __('Help Center') }}</span>
                    <h2 class="mb-0 mt-2">{{ __('Frequently Asked Questions') }}</h2>
                </div>
                <div class="accordion clean-accordion" id="aboutFaqAccordion">
                    @foreach ($faqs as $faq)
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="aboutFaqHeading{{ $faq->id }}">
                                <button class="accordion-button {{ $loop->first ? '' : 'collapsed' }}" type="button"
                                    data-bs-toggle="collapse" data-bs-target="#aboutFaqCollapse{{ $faq->id }}">
                                    {{ $faq->question }}
                                </button>
                            </h2>
                            <div id="aboutFaqCollapse{{ $faq->id }}" class="accordion-collapse collapse {{ $loop->first ? 'show' : '' }}" data-bs-parent="#aboutFaqAccordion">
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

        .mini-stat-box {
            background: #f8fbff;
            border: 1px solid rgba(54, 134, 252, 0.08);
            border-radius: 16px;
            padding: 14px 8px;
        }

        .mini-stat-box strong {
            display: block;
            font-size: 24px;
            color: var(--primary-color);
        }

        .mini-stat-box span {
            color: #6b7280;
            font-size: 13px;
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
