@extends('layouts.app')

@section('content')
    <div class="container py-5">
        <section class="public-page-hero p-4 p-lg-5 mb-4">
            <a href="{{ route('blog-list') }}" class="theme-btn-back py-12 px-24 mb-3 d-inline-block">{{ __('Back to Blog') }}</a>
            <p class="text-muted mb-2">{{ $blogDetails->blogCategory?->name }} · {{ $blogDetails->publish_date }}</p>
            <h1 class="display-6 fw-bold text-dark mb-0">{{ $blogDetails->title }}</h1>
        </section>

        <div class="public-info-card p-3 p-lg-4 mb-4">
            <img src="{{ $blogDetails->image }}" alt="{{ $blogDetails->title }}" class="img-fluid public-blog-hero mb-4">
            <div class="blog-content-wrap">
                {!! $blogDetails->details !!}
            </div>
        </div>

        @if ($relatedBlog->count())
            <section>
                <div class="mb-3">
                    <span class="section-mini-title">{{ __('More to read') }}</span>
                    <h3 class="mb-0 mt-2">{{ __('Related Posts') }}</h3>
                </div>
                <div class="row g-4">
                    @foreach ($relatedBlog as $blog)
                        <div class="col-md-6 col-xl-4">
                            <div class="public-blog-card card h-100 border-0 shadow-sm overflow-hidden">
                                <img src="{{ $blog->image }}" class="card-img-top public-blog-image" alt="{{ $blog->title }}">
                                <div class="card-body d-flex flex-column">
                                    <h5 class="card-title">{{ $blog->title }}</h5>
                                    <p class="text-muted mb-3">{{ \Illuminate\Support\Str::limit(strip_tags($blog->details), 120) }}</p>
                                    <a href="{{ route('blog-details', $blog->slug) }}" class="theme-btn py-12 px-24 mt-auto text-center">{{ __('Read More') }}</a>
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
        .public-page-hero,
        .public-info-card,
        .public-blog-card {
            background: #fff;
            border-radius: 24px;
            border: 1px solid rgba(54, 134, 252, 0.10);
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.06);
        }

        .public-page-hero {
            background: linear-gradient(135deg, rgba(54, 134, 252, 0.08), rgba(130, 83, 251, 0.05), #ffffff);
        }

        .public-blog-hero,
        .public-blog-image {
            width: 100%;
            object-fit: cover;
            border-radius: 20px;
        }

        .public-blog-hero {
            max-height: 420px;
        }

        .public-blog-image {
            height: 220px;
            border-radius: 0;
        }

        .blog-content-wrap {
            color: #4b5563;
            line-height: 1.75;
        }
    </style>
@endpush
