@extends('layouts.app')

@section('content')
    <div class="landing-page-wrap">

        <section class="landing-hero-section position-relative overflow-hidden">
            <div class="hero-shape hero-shape-1"></div>
            <div class="hero-shape hero-shape-2"></div>
            <div class="hero-shape hero-shape-3"></div>

            <div class="container py-5 py-lg-6 position-relative">
                <div class="landing-hero-card">
                    <div class="row align-items-center g-4 g-xl-5">
                        <div class="col-lg-7">
                            <span class="landing-hero-pill mb-3 d-inline-flex">
                                {{ __('Modern apartelle living in Tarlac') }}
                            </span>

                            <h1 class="landing-hero-title mb-3">
                                {{ __('Discover Gerona and Abagon properties with a premium visitor experience') }}
                            </h1>

                            <p class="landing-hero-text mb-4">
                                {{ __('Browse featured apartelles, explore amenities, check room details, and connect directly with the property owner through a cleaner and more modern public property portal.') }}
                            </p>

                            <div class="hero-actions d-flex flex-wrap gap-3 mb-4">
                                <a href="{{ route('listings') }}" class="theme-btn hero-btn-primary">
                                    <i class="fas fa-building me-2"></i>{{ __('Browse Properties') }}
                                </a>
                                <a href="{{ route('login') }}" class="theme-btn-back hero-btn-secondary">
                                    <i class="fas fa-right-to-bracket me-2"></i>{{ __('Login') }}
                                </a>
                                <a href="{{ route('contact-us') }}" class="btn btn-outline-primary hero-btn-outline">
                                    <i class="fas fa-envelope me-2"></i>{{ __('Contact Us') }}
                                </a>
                            </div>

                            <div class="row g-3 stats-grid">
                                <div class="col-md-4 d-flex">
                                    <div class="landing-stat-card h-100 w-100 text-center">
                                        <div class="stat-icon mx-auto"><i class="fas fa-hotel"></i></div>
                                        <h3 class="mb-1">{{ $properties->count() }}</h3>
                                        <h6 class="stat-title mb-2">{{ __('Featured Apartelles') }}</h6>
                                        <p class="stat-description mb-0">
                                            {{ __('Carefully presented properties ready for visitors to explore.') }}
                                        </p>
                                    </div>
                                </div>

                                <div class="col-md-4 d-flex">
                                    <div class="landing-stat-card h-100 w-100 text-center">
                                        <div class="stat-icon mx-auto"><i class="fas fa-clock"></i></div>
                                        <h3 class="mb-1">24/7</h3>
                                        <h6 class="stat-title mb-2">{{ __('Visitor Access') }}</h6>
                                        <p class="stat-description mb-0">
                                            {{ __('Browse listings anytime with a clean and accessible experience.') }}
                                        </p>
                                    </div>
                                </div>

                                <div class="col-md-4 d-flex">
                                    <div class="landing-stat-card h-100 w-100 text-center">
                                        <div class="stat-icon mx-auto"><i class="fas fa-circle-question"></i></div>
                                        <h3 class="mb-1">{{ max($faqs->count(), 3) }}</h3>
                                        <h6 class="stat-title mb-2">{{ __('Helpful Guides') }}</h6>
                                        <p class="stat-description mb-0">
                                            {{ __('Helpful answers and common visitor information in one place.') }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-5">
                            <div class="landing-showcase-card">
                                <div class="showcase-top d-flex justify-content-between align-items-center mb-4">
                                    <div>
                                        <span class="showcase-mini-title">{{ __('Featured stays') }}</span>
                                        <h5 class="mb-0 text-white">{{ __('Now showing') }}</h5>
                                    </div>
                                    <span class="showcase-live-badge">
                                        <span class="live-dot"></span>{{ __('Live') }}
                                    </span>
                                </div>

                                @foreach ($properties->take(2) as $property)
                                    <div class="showcase-property-item d-flex gap-3 align-items-center">
                                        @php
                                            $propertyImage = $property->images?->first();
                                            $propertyImagePath = $propertyImage && !empty($propertyImage->folder_name) && !empty($propertyImage->file_name)
                                                ? ($propertyImage->folder_name . '/' . $propertyImage->file_name)
                                                : (!empty($property->folder_name) && !empty($property->file_name) ? ($property->folder_name . '/' . $property->file_name) : null);
                                        @endphp
                                        <img src="{{ $propertyImagePath ? assetUrl($propertyImagePath) : asset('assets/images/no-image.jpg') }}"
                                            alt="{{ $property->name }}">
                                        <div class="flex-grow-1">
                                            <h6 class="mb-1 text-white">{{ $property->name }}</h6>
                                            <p class="mb-2 text-white-50 small">
                                                <i class="fas fa-location-dot me-1"></i>
                                                {{ $property->address ?: __('Prime Tarlac location') }}
                                            </p>
                                            <span class="showcase-price">{{ currencyPrice($property->price) }}</span>
                                        </div>
                                    </div>
                                @endforeach

                                <div class="showcase-badge-strip mt-4">
                                    <span>{{ __('Gerona Apartelle') }}</span>
                                    <span>{{ __('Abagon Apartelle') }}</span>
                                    <span>{{ __('Ready to view') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="container section-space">
            <div class="section-header d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
                <div>
                    <span class="section-mini-title">{{ __('Featured properties') }}</span>
                    <h2 class="section-title mb-1">{{ __('Current visitor listings') }}</h2>
                    <p class="section-text mb-0">
                        {{ __('Explore available apartelles and visitor-friendly spaces with direct access to detailed pages and pricing information.') }}
                    </p>
                </div>
                <a href="{{ route('listings') }}" class="section-link">
                    {{ __('View all listings') }} <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>

            <div class="row g-4">
                @forelse ($properties as $property)
                    <div class="col-md-6 col-xl-4">
                        <div class="property-showcase-card card border-0 h-100">
                            <div class="property-image-wrap position-relative">
                                @php
                                    $propertyImage = $property->images?->first();
                                    $propertyImagePath = $propertyImage && !empty($propertyImage->folder_name) && !empty($propertyImage->file_name)
                                        ? ($propertyImage->folder_name . '/' . $propertyImage->file_name)
                                        : (!empty($property->folder_name) && !empty($property->file_name) ? ($property->folder_name . '/' . $property->file_name) : null);
                                @endphp
                                <img src="{{ $propertyImagePath ? assetUrl($propertyImagePath) : asset('assets/images/no-image.jpg') }}"
                                    class="card-img-top" alt="{{ $property->name }}">
                                <span class="property-badge">{{ __('Featured') }}</span>
                            </div>

                            <div class="card-body d-flex flex-column p-4">
                                <div class="d-flex justify-content-between align-items-start gap-3 mb-2">
                                    <h5 class="card-title mb-0">{{ $property->name }}</h5>
                                    <span class="property-price">{{ currencyPrice($property->price) }}</span>
                                </div>

                                <p class="text-muted mb-3 property-address">
                                    <i class="fas fa-location-dot me-1 text-primary"></i>
                                    {{ $property->address ?: __('Clean, accessible, and guest-friendly location.') }}
                                </p>

                                <div class="d-flex flex-wrap gap-2 mb-4">
                                    <span class="feature-chip">{{ $property->type ?: __('Apartelle') }}</span>
                                    <span class="feature-chip">{{ __('Visitor Ready') }}</span>
                                    <span class="feature-chip">{{ __('Modern Stay') }}</span>
                                </div>

                                <a href="{{ route('listing.details', $property->slug) }}"
                                    class="theme-btn property-btn mt-auto text-center">
                                    {{ __('View Details') }}
                                </a>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="alert custom-empty-alert mb-0">
                            {{ __('Properties will appear here once listings are published from the owner/admin side.') }}
                        </div>
                    </div>
                @endforelse
            </div>
        </section>

        <section class="container section-space">
            <div class="row g-4">
                <div class="col-lg-6">
                    <div class="content-block-card h-100">
                        <span class="section-mini-title">{{ __('How it works') }}</span>
                        <h2 class="section-title mb-3">{{ __('Simple steps for visitors') }}</h2>

                        <div class="d-grid gap-3">
                            @forelse ($howItWorks->take(3) as $item)
                                <div class="step-card d-flex gap-3 align-items-start">
                                    <div class="step-number">{{ $loop->iteration }}</div>
                                    <div>
                                        <h6 class="mb-1">{{ $item->title }}</h6>
                                        <p class="mb-0 text-muted">{{ $item->summary }}</p>
                                    </div>
                                </div>
                            @empty
                                <div class="step-card d-flex gap-3 align-items-start">
                                    <div class="step-number">1</div>
                                    <div>
                                        <h6 class="mb-1">{{ __('Browse live properties') }}</h6>
                                        <p class="mb-0 text-muted">{{ __('Check Gerona, Abagon, and other published apartelle listings in one place.') }}</p>
                                    </div>
                                </div>
                                <div class="step-card d-flex gap-3 align-items-start">
                                    <div class="step-number">2</div>
                                    <div>
                                        <h6 class="mb-1">{{ __('Review details and amenities') }}</h6>
                                        <p class="mb-0 text-muted">{{ __('Open each property page to see photos, pricing, and useful location information.') }}</p>
                                    </div>
                                </div>
                                <div class="step-card d-flex gap-3 align-items-start">
                                    <div class="step-number">3</div>
                                    <div>
                                        <h6 class="mb-1">{{ __('Contact the owner directly') }}</h6>
                                        <p class="mb-0 text-muted">{{ __('Use the built-in contact form to ask about availability and next steps.') }}</p>
                                    </div>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="content-block-card h-100">
                        <span class="section-mini-title">{{ __('Why choose us') }}</span>
                        <h2 class="section-title mb-3">{{ __('A cleaner and more premium browsing experience') }}</h2>

                        <div class="row g-3">
                            @if ($features->count() || $advanceFeature->count())
                                @foreach ($features->take(2) as $feature)
                                    <div class="col-12">
                                        <div class="mini-feature-card">
                                            <div class="mini-feature-icon"><i class="fas fa-check"></i></div>
                                            <div>
                                                <h6>{{ $feature->title }}</h6>
                                                <p class="mb-0 text-muted">{{ $feature->summary }}</p>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach

                                @foreach ($advanceFeature->take(max(0, 2 - $features->take(2)->count())) as $item)
                                    <div class="col-12">
                                        <div class="mini-feature-card">
                                            <div class="mini-feature-icon"><i class="fas fa-star"></i></div>
                                            <div>
                                                <h6>{{ $item->title }}</h6>
                                                <p class="mb-0 text-muted">{{ $item->summary }}</p>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            @else
                                <div class="col-12">
                                    <div class="mini-feature-card">
                                        <div class="mini-feature-icon"><i class="fas fa-desktop"></i></div>
                                        <div>
                                            <h6>{{ __('Modern landing page') }}</h6>
                                            <p class="mb-0 text-muted">{{ __('A cleaner, more website-like public UI for visitors and prospective tenants.') }}</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="mini-feature-card">
                                        <div class="mini-feature-icon"><i class="fas fa-eye"></i></div>
                                        <div>
                                            <h6>{{ __('Visitor-first property browsing') }}</h6>
                                            <p class="mb-0 text-muted">{{ __('Easy viewing of listing details, pricing, and contact options on desktop and mobile.') }}</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="mini-feature-card">
                                        <div class="mini-feature-icon"><i class="fas fa-user-shield"></i></div>
                                        <div>
                                            <h6>{{ __('Clear login access') }}</h6>
                                            <p class="mb-0 text-muted">{{ __('Owners and admins can quickly sign in from the landing page to manage content.') }}</p>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="container section-space">
            <div class="row g-4 align-items-start">
                <div class="col-lg-7">
                    <div class="content-block-card h-100">
                        <span class="section-mini-title">{{ __('FAQs') }}</span>
                        <h2 class="section-title mb-3">{{ __('Questions visitors often ask') }}</h2>

                        <div class="accordion custom-accordion" id="homeFaqAccordion">
                            @if ($faqs->count())
                                @foreach ($faqs as $faq)
                                    <div class="accordion-item">
                                        <h2 class="accordion-header" id="faqHeading{{ $faq->id }}">
                                            <button class="accordion-button {{ $loop->first ? '' : 'collapsed' }}" type="button"
                                                data-bs-toggle="collapse" data-bs-target="#faqCollapse{{ $faq->id }}">
                                                {{ $faq->question }}
                                            </button>
                                        </h2>
                                        <div id="faqCollapse{{ $faq->id }}"
                                            class="accordion-collapse collapse {{ $loop->first ? 'show' : '' }}"
                                            data-bs-parent="#homeFaqAccordion">
                                            <div class="accordion-body">{!! $faq->answer !!}</div>
                                        </div>
                                    </div>
                                @endforeach
                            @else
                                <div class="accordion-item">
                                    <h2 class="accordion-header" id="faqStaticOne">
                                        <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faqStaticCollapseOne">
                                            {{ __('Can a visitor browse properties without logging in?') }}
                                        </button>
                                    </h2>
                                    <div id="faqStaticCollapseOne" class="accordion-collapse collapse show" data-bs-parent="#homeFaqAccordion">
                                        <div class="accordion-body">{{ __('Yes. Visitors can browse listings, view details, and contact the owner directly from the public site.') }}</div>
                                    </div>
                                </div>
                                <div class="accordion-item">
                                    <h2 class="accordion-header" id="faqStaticTwo">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqStaticCollapseTwo">
                                            {{ __('Where can admins manage the homepage content?') }}
                                        </button>
                                    </h2>
                                    <div id="faqStaticCollapseTwo" class="accordion-collapse collapse" data-bs-parent="#homeFaqAccordion">
                                        <div class="accordion-body">{{ __('Admins can update landing-page sections from the backend settings area after signing in.') }}</div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="content-block-card h-100 cta-side-card">
                        <span class="section-mini-title">{{ __('Owner / Admin access') }}</span>
                        <h2 class="section-title mb-3">{{ __('Need to manage listings?') }}</h2>
                        <p class="text-muted mb-4">
                            {{ __('Use the login page to update listings, manage homepage content, and maintain the public visitor experience.') }}
                        </p>
                        <div class="d-grid gap-3">
                            <a href="{{ route('login') }}" class="theme-btn hero-btn-primary text-center">
                                {{ __('Login to Dashboard') }}
                            </a>
                            <a href="{{ route('listings') }}" class="btn btn-outline-primary hero-btn-outline">
                                {{ __('Continue as Visitor') }}
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        @if ($latestBlogs->count())
            <section class="container section-space pb-5">
                <div class="section-header d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
                    <div>
                        <span class="section-mini-title">{{ __('Updates') }}</span>
                        <h2 class="section-title mb-0">{{ __('Latest Blog Posts') }}</h2>
                    </div>
                    <a href="{{ route('blog-list') }}" class="section-link">
                        {{ __('See all') }} <i class="fas fa-arrow-right ms-1"></i>
                    </a>
                </div>

                <div class="row g-4">
                    @foreach ($latestBlogs as $blog)
                        <div class="col-md-6 col-xl-4">
                            <div class="blog-card card h-100 border-0">
                                <div class="blog-image-wrap">
                                    <img src="{{ $blog->image }}" class="card-img-top" alt="{{ $blog->title }}">
                                </div>
                                <div class="card-body d-flex flex-column p-4">
                                    <p class="blog-date mb-2">{{ $blog->publish_date }}</p>
                                    <h5 class="card-title">{{ $blog->title }}</h5>
                                    <p class="text-muted mb-3">
                                        {{ \Illuminate\Support\Str::limit(strip_tags($blog->details), 120) }}
                                    </p>
                                    <a href="{{ route('blog-details', $blog->slug) }}" class="btn btn-outline-primary rounded-pill mt-auto">
                                        {{ __('Read More') }}
                                    </a>
                                </div>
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
        .landing-page-wrap {
            background:
                radial-gradient(circle at top left, rgba(59, 130, 246, 0.08), transparent 28%),
                radial-gradient(circle at top right, rgba(124, 58, 237, 0.06), transparent 30%),
                linear-gradient(180deg, #f8fbff 0%, #ffffff 35%, #f8fafc 100%);
        }

        .section-space {
            padding: 24px 0 32px;
        }

        .landing-hero-section {
            padding: 20px 0 30px;
        }

        .hero-shape {
            position: absolute;
            border-radius: 50%;
            filter: blur(90px);
            z-index: 0;
            opacity: .55;
        }

        .hero-shape-1 {
            width: 240px;
            height: 240px;
            background: rgba(59, 130, 246, 0.22);
            top: 30px;
            left: -80px;
        }

        .hero-shape-2 {
            width: 300px;
            height: 300px;
            background: rgba(124, 58, 237, 0.18);
            top: 20px;
            right: -100px;
        }

        .hero-shape-3 {
            width: 180px;
            height: 180px;
            background: rgba(14, 165, 233, 0.12);
            bottom: 0;
            left: 35%;
        }

        .landing-hero-card,
        .content-block-card,
        .property-showcase-card,
        .blog-card {
            background: rgba(255, 255, 255, 0.94);
            border: 1px solid rgba(37, 99, 235, 0.08);
            border-radius: 28px;
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.07);
            transition: all .35s ease;
        }

        .landing-hero-card {
            padding: 34px;
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.10), rgba(124, 58, 237, 0.06), rgba(255, 255, 255, 0.96));
            overflow: hidden;
            position: relative;
        }

        .landing-hero-pill,
        .section-mini-title {
            padding: 8px 14px;
            border-radius: 999px;
            background: rgba(59, 130, 246, 0.10);
            color: var(--primary-color);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        .landing-hero-title {
            font-size: clamp(2.1rem, 4vw, 3.5rem);
            line-height: 1.12;
            font-weight: 800;
            color: #0f172a;
            max-width: 760px;
        }

        .landing-hero-text {
            font-size: 1.05rem;
            line-height: 1.85;
            color: #475569;
            max-width: 680px;
        }

        .hero-btn-primary,
        .hero-btn-secondary,
        .hero-btn-outline,
        .property-btn {
            min-height: 52px;
            padding: 12px 24px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            transition: all .3s ease;
        }

        .hero-btn-primary:hover,
        .hero-btn-secondary:hover,
        .hero-btn-outline:hover,
        .property-btn:hover {
            transform: translateY(-2px);
        }

        .stats-grid .col-md-4 {
            display: flex;
        }

        .landing-stat-card {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 24px 20px;
            min-height: 220px;
            text-align: center;
            background: rgba(255, 255, 255, 0.88);
            border: 1px solid rgba(37, 99, 235, 0.08);
            border-radius: 22px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.04);
            transition: all .3s ease;
        }

        .landing-stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 18px 35px rgba(15, 23, 42, 0.08);
        }

        .stat-icon {
            width: 52px;
            height: 52px;
            border-radius: 16px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.14), rgba(124, 58, 237, 0.12));
            color: var(--primary-color);
            font-size: 20px;
            margin-bottom: 14px;
        }

        .landing-stat-card h3 {
            font-size: 2rem;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 6px;
        }

        .stat-title {
            font-size: 1rem;
            font-weight: 700;
            color: #1e293b;
        }

        .stat-description {
            font-size: 0.92rem;
            line-height: 1.6;
            color: #64748b;
            max-width: 220px;
            margin: 0 auto;
        }

        .landing-showcase-card {
            background: linear-gradient(180deg, #0f172a 0%, #172554 100%);
            border-radius: 28px;
            padding: 28px;
            box-shadow: 0 24px 50px rgba(15, 23, 42, 0.22);
            height: 100%;
        }

        .showcase-mini-title {
            display: block;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: rgba(255, 255, 255, 0.65);
            font-weight: 700;
            margin-bottom: 4px;
        }

        .showcase-live-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.10);
            color: #fff;
            padding: 8px 14px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .04em;
        }

        .live-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #22c55e;
            box-shadow: 0 0 0 4px rgba(34, 197, 94, 0.16);
        }

        .showcase-property-item {
            padding: 16px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.10);
        }

        .showcase-property-item:last-child {
            border-bottom: none;
        }

        .showcase-property-item img {
            width: 78px;
            height: 78px;
            object-fit: cover;
            border-radius: 18px;
            border: 2px solid rgba(255, 255, 255, 0.08);
        }

        .showcase-price {
            display: inline-block;
            background: rgba(255, 255, 255, 0.10);
            color: #fff;
            padding: 7px 12px;
            border-radius: 999px;
            font-weight: 700;
            font-size: 0.9rem;
        }

        .showcase-badge-strip {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .showcase-badge-strip span {
            background: rgba(255, 255, 255, 0.10);
            color: #fff;
            padding: 8px 14px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
        }

        .section-title {
            font-size: clamp(1.6rem, 2vw, 2.2rem);
            font-weight: 800;
            color: #0f172a;
        }

        .section-text {
            color: #64748b;
            max-width: 720px;
        }

        .section-link {
            color: var(--primary-color);
            font-weight: 700;
            text-decoration: none;
        }

        .section-link:hover {
            text-decoration: underline;
        }

        .property-showcase-card,
        .blog-card,
        .content-block-card {
            overflow: hidden;
        }

        .property-showcase-card:hover,
        .blog-card:hover,
        .content-block-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 24px 50px rgba(15, 23, 42, 0.10);
        }

        .property-image-wrap {
            overflow: hidden;
        }

        .property-image-wrap img,
        .blog-image-wrap img {
            width: 100%;
            object-fit: cover;
            transition: transform .45s ease;
        }

        .property-image-wrap img {
            height: 240px;
        }

        .blog-image-wrap img {
            height: 220px;
        }

        .property-showcase-card:hover .property-image-wrap img,
        .blog-card:hover .blog-image-wrap img {
            transform: scale(1.05);
        }

        .property-badge {
            position: absolute;
            top: 16px;
            left: 16px;
            background: rgba(15, 23, 42, 0.78);
            color: #fff;
            padding: 8px 14px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            backdrop-filter: blur(8px);
        }

        .property-price {
            color: var(--primary-color);
            font-weight: 800;
            white-space: nowrap;
        }

        .property-address {
            min-height: 48px;
        }

        .feature-chip {
            background: #eef4ff;
            color: #2563eb;
            padding: 7px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            border: 1px solid rgba(37, 99, 235, 0.08);
        }

        .content-block-card {
            padding: 28px;
        }

        .step-card {
            background: #f8fbff;
            border: 1px solid rgba(37, 99, 235, 0.08);
            border-radius: 20px;
            padding: 18px;
            transition: all .3s ease;
        }

        .step-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 14px 30px rgba(15, 23, 42, 0.05);
        }

        .step-number {
            min-width: 42px;
            height: 42px;
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: #fff;
            font-weight: 800;
            box-shadow: 0 10px 22px rgba(37, 99, 235, 0.24);
        }

        .mini-feature-card {
            background: #f8fbff;
            border: 1px solid rgba(37, 99, 235, 0.08);
            border-radius: 20px;
            padding: 18px;
            display: flex;
            gap: 14px;
            align-items: flex-start;
            transition: all .3s ease;
        }

        .mini-feature-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 14px 30px rgba(15, 23, 42, 0.05);
        }

        .mini-feature-card h6 {
            margin-bottom: 6px;
            font-weight: 700;
            color: #0f172a;
        }

        .mini-feature-icon {
            min-width: 42px;
            width: 42px;
            height: 42px;
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.14), rgba(124, 58, 237, 0.12));
            color: var(--primary-color);
            font-size: 16px;
        }

        .custom-accordion .accordion-item {
            border: 1px solid rgba(37, 99, 235, 0.08);
            border-radius: 18px !important;
            overflow: hidden;
            margin-bottom: 14px;
        }

        .custom-accordion .accordion-button {
            background: #fff;
            color: #0f172a;
            font-weight: 700;
            padding: 18px 20px;
            box-shadow: none;
        }

        .custom-accordion .accordion-button:not(.collapsed) {
            background: rgba(59, 130, 246, 0.04);
            color: var(--primary-color);
        }

        .custom-accordion .accordion-body {
            color: #475569;
            line-height: 1.8;
            background: #fff;
        }

        .cta-side-card {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.10), rgba(124, 58, 237, 0.08), rgba(255, 255, 255, 0.94));
        }

        .blog-date {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: var(--primary-color);
            font-weight: 700;
        }

        .custom-empty-alert {
            background: rgba(59, 130, 246, 0.05);
            color: #1e3a8a;
            border: 1px solid rgba(59, 130, 246, 0.10);
            border-radius: 18px;
            padding: 18px 20px;
        }

        @media (max-width: 991.98px) {
            .landing-hero-card {
                padding: 24px;
            }

            .landing-hero-title {
                font-size: 2.2rem;
            }
        }

        @media (max-width: 767.98px) {
            .landing-stat-card {
                min-height: auto;
            }

            .stat-description {
                max-width: 100%;
            }
        }

        @media (max-width: 575.98px) {
            .landing-hero-title {
                font-size: 1.9rem;
            }

            .hero-btn-primary,
            .hero-btn-secondary,
            .hero-btn-outline,
            .property-btn {
                width: 100%;
            }

            .landing-hero-card,
            .content-block-card,
            .property-showcase-card,
            .blog-card,
            .landing-showcase-card {
                border-radius: 22px;
            }
        }
    </style>
@endpush