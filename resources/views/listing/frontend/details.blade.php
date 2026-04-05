@extends('layouts.app')

@section('content')
    @php
        $amenities = json_decode($listing->amenities) ?? [];
        $advantages = json_decode($listing->advantage) ?? [];
    @endphp

    <div class="container py-5">
        <section class="detail-hero-card p-4 p-lg-5 mb-4">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                <div>
                    <span class="section-mini-title">{{ __('Property Details') }}</span>
                    <h1 class="display-6 fw-bold text-dark mt-3 mb-2">{{ $listing->name }}</h1>
                    <p class="text-muted mb-2">
                        <i class="fas fa-map-marker-alt text-primary me-1"></i>{{ $listing->address ?: __('Location available on request') }}
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        @if ($listing->type)
                            <span class="feature-chip">{{ $listing->type }}</span>
                        @endif
                        @if ($listing->bed_room)
                            <span class="feature-chip">{{ $listing->bed_room }} {{ __('Beds') }}</span>
                        @endif
                        @if ($listing->bath_room)
                            <span class="feature-chip">{{ $listing->bath_room }} {{ __('Baths') }}</span>
                        @endif
                    </div>
                </div>
                <div class="text-lg-end">
                    <a href="{{ route('listings') }}" class="theme-btn-back py-12 px-20 mb-2 d-inline-block">{{ __('Back to Listings') }}</a>
                    <div class="detail-price-box mt-2">
                        <small class="text-muted d-block">{{ __('Starting Price') }}</small>
                        <strong>{{ currencyPrice($listing->price) }} /
                            @if ($listing->price_duration_type == DURATION_TYPE_MONTHLY)
                                {{ __('Month') }}
                            @elseif($listing->price_duration_type == DURATION_TYPE_YEARLY)
                                {{ __('Yearly') }}
                            @else
                                {{ __('Custom') }}
                            @endif
                        </strong>
                    </div>
                </div>
            </div>
        </section>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="detail-content-card p-3 p-lg-4 mb-4">
                    <div class="property-slider-area owl-carousel mb-3">
                        @forelse ($images as $image)
                            <div class="single-property-slider">
                                <img src="{{ !empty($image->folder_name) && !empty($image->file_name) ? assetUrl($image->folder_name . '/' . $image->file_name) : asset('assets/images/no-image.jpg') }}"
                                    alt="{{ $listing->name }}">
                            </div>
                        @empty
                            <div class="single-property-slider">
                                <img src="{{ asset('assets/images/no-image.jpg') }}" alt="{{ $listing->name }}">
                            </div>
                        @endforelse
                    </div>
                </div>

                <div class="detail-content-card p-4 mb-4">
                    <h4 class="mb-3">{{ __('Description') }}</h4>
                    <div class="text-muted property-description-copy">{!! $listing->details !!}</div>
                </div>

                <div class="detail-content-card p-4 mb-4">
                    <h4 class="mb-3">{{ __('Quick Overview') }}</h4>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="overview-item"><strong>{{ __('Interior') }}:</strong> {{ $listing->interior ?: __('N/A') }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="overview-item"><strong>{{ __('Type') }}:</strong> {{ $listing->type ?: __('Property') }}</div>
                        </div>
                        @if ($listing->bed_room)
                            <div class="col-md-6">
                                <div class="overview-item"><strong>{{ __('Bedrooms') }}:</strong> {{ $listing->bed_room }}</div>
                            </div>
                        @endif
                        @if ($listing->bath_room)
                            <div class="col-md-6">
                                <div class="overview-item"><strong>{{ __('Bathrooms') }}:</strong> {{ $listing->bath_room }}</div>
                            </div>
                        @endif
                        @if ($listing->kitchen_room)
                            <div class="col-md-6">
                                <div class="overview-item"><strong>{{ __('Kitchens') }}:</strong> {{ $listing->kitchen_room }}</div>
                            </div>
                        @endif
                        @if ($listing->dining_room)
                            <div class="col-md-6">
                                <div class="overview-item"><strong>{{ __('Dining Rooms') }}:</strong> {{ $listing->dining_room }}</div>
                            </div>
                        @endif
                        @if ($listing->living_room)
                            <div class="col-md-6">
                                <div class="overview-item"><strong>{{ __('Living Rooms') }}:</strong> {{ $listing->living_room }}</div>
                            </div>
                        @endif
                        @if ($listing->storage_room)
                            <div class="col-md-6">
                                <div class="overview-item"><strong>{{ __('Storage Rooms') }}:</strong> {{ $listing->storage_room }}</div>
                            </div>
                        @endif
                        @foreach (explode(',', $listing->other_room) as $room)
                            @if ($room)
                                <div class="col-md-6">
                                    <div class="overview-item"><strong>{{ __('Other Room') }}:</strong> {{ $room }}</div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>

                @if (count($amenities))
                    <div class="detail-content-card p-4 mb-4">
                        <h4 class="mb-3">{{ __('Amenities') }}</h4>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($amenities as $amenity)
                                <span class="feature-chip">{{ getPropertyAmenities($amenity) }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if (count($advantages))
                    <div class="detail-content-card p-4 mb-4">
                        <h4 class="mb-3">{{ __('Advantages') }}</h4>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($advantages as $advantage)
                                <span class="feature-chip">{{ getPropertyAdvantages($advantage) }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="detail-content-card p-4 mb-4">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
                        <div>
                            <h4 class="mb-1">{{ __('Nearby Information') }}</h4>
                            <p class="text-muted mb-0">{{ __('Useful places and contact details near the property.') }}</p>
                        </div>
                        <button class="theme-btn py-12 px-24" data-bs-toggle="modal" data-bs-target="#contactModal">
                            {{ __('Contact Us') }}
                        </button>
                    </div>

                    <div class="row g-3">
                        @forelse ($information as $info)
                            <div class="col-md-6">
                                <div class="nearby-modern-card h-100">
                                    <img src="{{ !empty($info->folder_name) && !empty($info->file_name) ? assetUrl($info->folder_name . '/' . $info->file_name) : asset('assets/images/no-image.jpg') }}"
                                        alt="{{ $info->name }}">
                                    <div>
                                        <h6 class="mb-1">{{ $info->name }}</h6>
                                        <p class="text-muted small mb-2">{!! Str::limit($info->details, 90, '...') !!}</p>
                                        <p class="mb-1"><strong>{{ __('Distance') }}:</strong> {{ $info->distance }}</p>
                                        <p class="mb-0"><strong>{{ __('Contact') }}:</strong> <a href="tel:{{ $info->contact_number }}">{{ $info->contact_number }}</a></p>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="col-12">
                                <p class="text-muted mb-0">{{ __('No nearby information has been added yet.') }}</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="detail-sidebar-card p-4 mb-4">
                    <div class="text-center mb-3">
                        <img src="{{ !empty($listing->folder_name) && !empty($listing->file_name) ? assetUrl($listing->folder_name . '/' . $listing->file_name) : asset('assets/images/no-image.jpg') }}"
                            alt="{{ $listing->name }}" class="owner-preview-image">
                    </div>
                    <h5 class="mb-1 text-center">{{ trim(($listing->first_name ?? '') . ' ' . ($listing->last_name ?? '')) ?: __('Property Owner') }}</h5>
                    <p class="text-muted text-center mb-3">{{ __('Ready to answer inquiries') }}</p>

                    <div class="d-grid gap-2 mb-3">
                        @if ($listing->contact_number)
                            <a href="tel:{{ $listing->contact_number }}" class="btn btn-outline-primary">
                                <i class="fas fa-phone-alt me-2"></i>{{ $listing->contact_number }}
                            </a>
                        @endif
                        @if ($listing->email)
                            <a href="mailto:{{ $listing->email }}" class="btn btn-outline-primary">
                                <i class="far fa-envelope me-2"></i>{{ $listing->email }}
                            </a>
                        @endif
                    </div>

                    <button class="theme-btn py-12 px-24 w-100" data-bs-toggle="modal" data-bs-target="#contactModal">
                        {{ __('Send Inquiry') }}
                    </button>
                </div>

                <div class="detail-sidebar-card p-3 p-lg-4">
                    <h5 class="mb-3">{{ __('Location Map') }}</h5>
                    <div id="map" class="w-100 detail-map-box"></div>
                </div>
            </div>
        </div>

        @if ($relatedListings->count())
            <section class="mt-5">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <div>
                        <span class="section-mini-title">{{ __('More options') }}</span>
                        <h3 class="mb-0 mt-2">{{ __('Related Properties') }}</h3>
                    </div>
                </div>
                <div class="row g-4">
                    @foreach ($relatedListings as $relatedListing)
                        <div class="col-md-6 col-xl-4">
                            <div class="listing-page-card card border-0 h-100 shadow-sm overflow-hidden">
                                <img src="{{ !empty($relatedListing->folder_name) && !empty($relatedListing->file_name) ? assetUrl($relatedListing->folder_name . '/' . $relatedListing->file_name) : asset('assets/images/no-image.jpg') }}"
                                    alt="{{ $relatedListing->name }}" class="card-img-top listing-card-image">
                                <div class="card-body d-flex flex-column">
                                    <h5 class="card-title">{{ $relatedListing->name }}</h5>
                                    <p class="text-muted mb-2">{{ $relatedListing->address }}</p>
                                    <p class="mb-3 text-primary fw-semibold">
                                        {{ currencyPrice($relatedListing->price) }}/
                                        @if ($relatedListing->price_duration_type == DURATION_TYPE_MONTHLY)
                                            {{ __('Month') }}
                                        @elseif($relatedListing->price_duration_type == DURATION_TYPE_YEARLY)
                                            {{ __('Yearly') }}
                                        @else
                                            {{ __('Custom') }}
                                        @endif
                                    </p>
                                    <a href="{{ route('listing.details', $relatedListing->slug) }}" class="theme-btn py-12 px-24 mt-auto text-center">{{ __('View Details') }}</a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    <div class="modal fade bd-example-modal-lg" id="contactModal" tabindex="-1" aria-labelledby="contactModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg customs-model">
            <div class="modal-content">
                <div class="customs-model-content">
                    <div class="contact-us">
                        <p>{{ $listing->name }}</p>
                    </div>
                    <div class="contact-us-from-properties">
                        <form class="ajax" action="{{ route('listing.contact.store') }}" method="POST" data-handler="getShowMessage">
                            @csrf
                            <input type="hidden" name="id" value="{{ $listing->id }}">
                            <div class="row">
                                <div class="col-lg-6">
                                    <div class="single-contact-us-from">
                                        <label for="name">{{ __('Full Name') }}</label>
                                        <input class="form-control" type="text" placeholder="{{ __('Full Name') }}" id="name" name="name">
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="single-contact-us-from">
                                        <label for="email">{{ __('Email') }}</label>
                                        <input class="form-control" type="email" placeholder="{{ __('Email') }}" id="email" name="email">
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="single-contact-us-from">
                                        <label for="phone">{{ __('Phone Number') }}</label>
                                        <input class="form-control" type="text" placeholder="{{ __('Phone Number') }}" id="phone" name="phone">
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="single-contact-us-from">
                                        <label for="profession">{{ __('Profession') }}</label>
                                        <input class="form-control" type="text" placeholder="{{ __('Profession') }}" id="profession" name="profession">
                                    </div>
                                </div>
                                <div class="col-lg-12">
                                    <div class="single-contact-us-from">
                                        <label for="details">{{ __('Details') }}</label>
                                        <textarea name="details" id="details" class="form-control" rows="10" placeholder="{{ __('Details') }}"></textarea>
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="submit-box-text">
                                        <button type="submit" class="btn rounded theme-btn py-3 px-4 mt-3 me-4">{{ __('Submit') }}</button>
                                        <button type="button" data-bs-dismiss="modal" class="btn theme-btn-outline py-3 px-4 mt-3">{{ __('Cancel') }}</button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('style')
    <link rel="stylesheet" href="{{ asset('assets/properties/css/properties.css') }}">
    <link href='https://api.mapbox.com/mapbox.js/v3.3.1/mapbox.css' rel='stylesheet' />
    <link href='https://api.mapbox.com/mapbox.js/plugins/leaflet-markercluster/v1.0.0/MarkerCluster.css' rel='stylesheet' />
    <link href='https://api.mapbox.com/mapbox.js/plugins/leaflet-markercluster/v1.0.0/MarkerCluster.Default.css' rel='stylesheet' />
    <style>
        .detail-hero-card,
        .detail-content-card,
        .detail-sidebar-card {
            background: #fff;
            border-radius: 24px;
            border: 1px solid rgba(54, 134, 252, 0.10);
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.06);
        }

        .detail-hero-card {
            background: linear-gradient(135deg, rgba(54, 134, 252, 0.08), rgba(130, 83, 251, 0.05), #ffffff);
        }

        .detail-price-box {
            background: #f8fbff;
            border: 1px solid rgba(54, 134, 252, 0.10);
            border-radius: 16px;
            padding: 12px 16px;
        }

        .property-slider-area img {
            height: 340px;
            width: 100%;
            object-fit: cover;
            border-radius: 20px;
        }

        .overview-item {
            background: #f8fbff;
            border-radius: 14px;
            padding: 12px 14px;
            border: 1px solid rgba(54, 134, 252, 0.08);
            height: 100%;
        }

        .owner-preview-image {
            width: 88px;
            height: 88px;
            object-fit: cover;
            border-radius: 20px;
            border: 4px solid #eef5ff;
        }

        .detail-map-box {
            height: 360px;
            border-radius: 18px;
            border: 1px solid rgba(54, 134, 252, 0.16);
        }

        .nearby-modern-card {
            display: flex;
            gap: 14px;
            background: #f8fbff;
            border: 1px solid rgba(54, 134, 252, 0.08);
            border-radius: 18px;
            padding: 14px;
        }

        .nearby-modern-card img {
            width: 88px;
            height: 88px;
            object-fit: cover;
            border-radius: 16px;
        }

        @media (max-width: 767px) {
            .property-slider-area img {
                height: 240px;
            }

            .nearby-modern-card {
                flex-direction: column;
            }
        }
    </style>
@endpush

@push('script')
    <script src='https://api.mapbox.com/mapbox.js/v3.3.1/mapbox.js'></script>
    <script src='https://api.mapbox.com/mapbox.js/plugins/leaflet-markercluster/v1.0.0/leaflet.markercluster.js'></script>
    <script>
        $('.property-slider-area').owlCarousel({
            loop: false,
            margin: 20,
            nav: true,
            navText: ['<i class="fas fa-chevron-left"></i>', '<i class="fas fa-chevron-right"></i>'],
            responsive: {
                0: {
                    items: 1
                },
                600: {
                    items: 1
                },
                1024: {
                    items: 1
                }
            }
        })

        L.mapbox.accessToken = "{{ getOption('map_api_key') }}";
        const mapData = @json($mapData);

        window.map = L.mapbox.map('map')
            .setView([-37.82, 175.215], 14)
            .addLayer(L.mapbox.styleLayer('mapbox://styles/mapbox/streets-v11'));

        window.markers = L.markerClusterGroup({
            iconCreateFunction: function(cluster) {
                var childCount = cluster.getChildCount();
                return new L.DivIcon({
                    html: '<div><span>' + childCount + '</span></div>',
                    className: 'd-flex justify-content-center align-items-center bg-theme font-bold rounded-5 text-white',
                    iconSize: [40, 40]
                });
            }
        });

        if (mapData.length > 0) {
            mapData.forEach(feature => {
                var popupContent = feature.properties.popup;
                var marker = L.marker(new L.LatLng(feature.coordinates.lat, feature.coordinates.long), {
                    icon: L.icon({
                        iconUrl: feature.properties.image,
                        iconSize: [40, 40],
                        className: 'border border-3 border-light rounded-5',
                    }),
                    title: feature.properties.name
                });
                marker.bindPopup(popupContent);
                window.markers.addLayer(marker);
            });

            window.map.addLayer(window.markers);
            window.map.fitBounds(window.markers.getBounds())
        }
    </script>
@endpush
