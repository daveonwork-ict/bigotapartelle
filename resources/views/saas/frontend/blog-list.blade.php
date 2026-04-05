@extends('layouts.app')

@section('content')
    <div class="container py-5">
        <section class="public-page-hero p-4 p-lg-5 mb-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <span class="section-mini-title">{{ __('Latest Updates') }}</span>
                    <h1 class="display-6 fw-bold text-dark mt-3 mb-2">{{ __('Blog and property insights') }}</h1>
                    <p class="text-muted mb-0">{{ __('News, updates, and helpful information for visitors and tenants.') }}</p>
                </div>
                <a href="{{ route('frontend') }}" class="theme-btn-back py-12 px-24">{{ __('Back to Home') }}</a>
            </div>
        </section>

        <div class="row g-4">
            @forelse ($blogData as $blog)
                <div class="col-md-6 col-xl-4">
                    <div class="public-blog-card card border-0 h-100 shadow-sm overflow-hidden">
                        <img src="{{ $blog->image }}" class="card-img-top public-blog-image" alt="{{ $blog->title }}">
                        <div class="card-body d-flex flex-column">
                            <p class="small text-muted mb-2">{{ $blog->blogCategory?->name }} · {{ $blog->publish_date }}</p>
                            <h5 class="card-title">{{ $blog->title }}</h5>
                            <p class="text-muted mb-3">{{ \Illuminate\Support\Str::limit(strip_tags($blog->details), 140) }}</p>
                            <a href="{{ route('blog-details', $blog->slug) }}" class="theme-btn py-12 px-24 mt-auto text-center">{{ __('Read More') }}</a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="empty-listing-state text-center py-5 px-4">
                        <h3 class="mb-2">{{ __('No blog posts published yet') }}</h3>
                        <p class="text-muted mb-0">{{ __('Once articles are added from the admin panel, they will appear here automatically.') }}</p>
                    </div>
                </div>
            @endforelse
        </div>

        @if ($blogData->count())
            <div class="mt-4">
                {{ $blogData->links() }}
            </div>
        @endif
    </div>
@endsection

@push('style')
    <style>
        .public-page-hero,
        .public-blog-card,
        .empty-listing-state {
            background: #fff;
            border-radius: 24px;
            border: 1px solid rgba(54, 134, 252, 0.10);
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.06);
        }

        .public-page-hero {
            background: linear-gradient(135deg, rgba(54, 134, 252, 0.08), rgba(130, 83, 251, 0.05), #ffffff);
        }

        .public-blog-image {
            height: 230px;
            object-fit: cover;
        }
    </style>
@endpush
