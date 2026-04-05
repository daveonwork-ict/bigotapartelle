@extends('layouts.app')

@section('content')
    <div class="container py-5">
        <section class="listing-hero-card p-4 p-lg-5 mb-4">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <span class="section-mini-title">{{ __('Visitor Listings') }}</span>
                    <h1 class="display-6 fw-bold text-dark mt-3 mb-2">{{ __('Browse available apartelles and rental spaces') }}</h1>
                    <p class="text-muted mb-0">
                        {{ __('Explore Gerona, Abagon, and other published listings through a cleaner and more professional property website experience.') }}
                    </p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="{{ route('frontend') }}" class="theme-btn-back py-12 px-20 me-2">{{ __('Back Home') }}</a>
                    <a href="{{ route('login') }}" class="theme-btn py-12 px-20">{{ __('Login') }}</a>
                </div>
            </div>
        </section>

        <section class="listing-filter-card p-4 mb-4">
            <form action="{{ route('listings') }}" method="GET" id="searchForm">
                <div class="row g-3 align-items-end">
                    <div class="col-lg-3 col-md-6">
                        <label class="form-label fw-semibold">{{ __('Search') }}</label>
                        <input type="search" class="form-control" placeholder="{{ __('Property name or location') }}"
                            name="q" id="search" value="{{ request('q') }}">
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <label class="form-label fw-semibold">{{ __('Province') }}</label>
                        <select name="province" id="province" class="form-select">
                            <option value="">{{ __('All') }}</option>
                            @foreach ($provinces as $province)
                                @if ($province)
                                    <option value="{{ $province }}" {{ request('province', request('state')) == $province ? 'selected' : '' }}>
                                        {{ $province }}
                                    </option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <label class="form-label fw-semibold">{{ __('City / Municipality') }}</label>
                        <select name="city" id="city" class="form-select">
                            <option value="">{{ __('All') }}</option>
                            @foreach ($cities as $city)
                                @if ($city)
                                    <option value="{{ $city }}" {{ request('city') == $city ? 'selected' : '' }}>
                                        {{ $city }}
                                    </option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <label class="form-label fw-semibold">{{ __('Barangay') }}</label>
                        <select name="barangay" id="barangay" class="form-select">
                            <option value="">{{ __('All') }}</option>
                            @foreach ($barangays as $barangay)
                                @if ($barangay)
                                    <option value="{{ $barangay }}" {{ request('barangay') == $barangay ? 'selected' : '' }}>
                                        {{ $barangay }}
                                    </option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-1 col-md-4">
                        <label class="form-label fw-semibold">{{ __('Beds') }}</label>
                        <select name="bed_room" id="bed_room" class="form-select">
                            <option value="">{{ __('All') }}</option>
                            @if ($bedRooms->isEmpty())
                                <option value="" disabled>{{ __('No data yet') }}</option>
                            @endif
                            @foreach ($bedRooms as $bedRoom)
                                @if ($bedRoom)
                                    <option value="{{ $bedRoom }}" {{ request('bed_room') == $bedRoom ? 'selected' : '' }}>
                                        {{ $bedRoom }}
                                    </option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-1 col-md-4">
                        <label class="form-label fw-semibold">{{ __('Baths') }}</label>
                        <select name="bath_room" id="bath_room" class="form-select">
                            <option value="">{{ __('All') }}</option>
                            @if ($bathRooms->isEmpty())
                                <option value="" disabled>{{ __('No data yet') }}</option>
                            @endif
                            @foreach ($bathRooms as $bathRoom)
                                @if ($bathRoom)
                                    <option value="{{ $bathRoom }}" {{ request('bath_room') == $bathRoom ? 'selected' : '' }}>
                                        {{ $bathRoom }}
                                    </option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-1 col-md-4">
                        <label class="form-label fw-semibold">{{ __('Kitchens') }}</label>
                        <select name="kitchen" id="kitchen" class="form-select">
                            <option value="">{{ __('All') }}</option>
                            @if ($kitchens->isEmpty())
                                <option value="" disabled>{{ __('No data yet') }}</option>
                            @endif
                            @foreach ($kitchens as $kitchen)
                                @if ($kitchen)
                                    <option value="{{ $kitchen }}" {{ request('kitchen') == $kitchen ? 'selected' : '' }}>
                                        {{ $kitchen }}
                                    </option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                </div>
            </form>
        </section>

        @if (count($listings))
            <div class="row g-4">
                <div class="col-xl-4">
                    <div class="map-card-wrap p-3 p-lg-4 h-100">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <h5 class="mb-1">{{ __('Property Map') }}</h5>
                                <p class="text-muted small mb-0">{{ __('View listing locations visually.') }}</p>
                            </div>
                            <span class="results-badge">{{ $listings->total() }} {{ __('results') }}</span>
                        </div>
                        <div id="map" class="w-100 listing-map-box"></div>
                    </div>
                </div>

                <div class="col-xl-8">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                        <div>
                            <h4 class="mb-1">{{ __('Available Listings') }}</h4>
                            <p class="text-muted mb-0">
                                {{ __('Showing') }} {{ $listings->firstItem() }}-{{ $listings->lastItem() }} {{ __('of') }} {{ $listings->total() }}
                            </p>
                        </div>
                    </div>

                    <div class="row g-4">
                        @foreach ($listings as $listing)
                            <div class="col-md-6">
                                <div class="listing-page-card card border-0 h-100 shadow-sm overflow-hidden">
                                    <div class="position-relative">
                                        <img src="{{ !empty($listing->folder_name) && !empty($listing->file_name) ? assetUrl($listing->folder_name . '/' . $listing->file_name) : asset('assets/images/no-image.jpg') }}"
                                            alt="{{ $listing->name }}" class="card-img-top listing-card-image">
                                        <span class="property-badge">{{ $listing->type ?: __('Property') }}</span>
                                    </div>
                                    <div class="card-body d-flex flex-column">
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                            <h5 class="card-title mb-0">{{ $listing->name }}</h5>
                                            <span class="text-primary fw-bold text-end">{{ currencyPrice($listing->price) }}</span>
                                        </div>
                                        <p class="text-muted mb-3">
                                            <i class="fas fa-map-marker-alt text-primary me-1"></i>{{ $listing->address ?: __('Location available on request') }}
                                        </p>
                                        <div class="d-flex flex-wrap gap-2 mb-3">
                                            @if ($listing->interior)
                                                <span class="feature-chip">{{ $listing->interior }}</span>
                                            @endif
                                            @if ($listing->bed_room)
                                                <span class="feature-chip">{{ $listing->bed_room }} {{ __('Beds') }}</span>
                                            @endif
                                            @if ($listing->bath_room)
                                                <span class="feature-chip">{{ $listing->bath_room }} {{ __('Baths') }}</span>
                                            @endif
                                        </div>
                                        <a href="{{ route('listing.details', $listing->slug) }}" class="theme-btn py-12 px-24 mt-auto text-center">
                                            {{ __('View Details') }}
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-4">
                        {{ $listings->appends(request()->query())->links() }}
                    </div>
                </div>
            </div>
        @else
            <div class="empty-listing-state text-center py-5 px-4">
                <h3 class="mb-2">{{ __('No properties matched your search') }}</h3>
                <p class="text-muted mb-3">{{ __('Try adjusting the filters or return later for more published listings.') }}</p>
                <a href="{{ route('listings') }}" class="theme-btn py-12 px-24">{{ __('Reset Filters') }}</a>
            </div>
        @endif
    </div>
@endsection

@push('style')
    <link rel="stylesheet" href="{{ asset('assets/properties/css/properties.css') }}">
    <link href='https://api.mapbox.com/mapbox.js/v3.3.1/mapbox.css' rel='stylesheet' />
    <link href='https://api.mapbox.com/mapbox.js/plugins/leaflet-markercluster/v1.0.0/MarkerCluster.css' rel='stylesheet' />
    <link href='https://api.mapbox.com/mapbox.js/plugins/leaflet-markercluster/v1.0.0/MarkerCluster.Default.css' rel='stylesheet' />
    <style>
        .listing-hero-card,
        .listing-filter-card,
        .map-card-wrap,
        .empty-listing-state {
            background: #fff;
            border-radius: 24px;
            border: 1px solid rgba(54, 134, 252, 0.10);
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.06);
        }

        .listing-hero-card {
            background: linear-gradient(135deg, rgba(54, 134, 252, 0.08), rgba(130, 83, 251, 0.05), #ffffff);
        }

        .listing-card-image {
            height: 230px;
            object-fit: cover;
        }

        .listing-map-box {
            height: 540px;
            border-radius: 18px;
            border: 1px solid rgba(54, 134, 252, 0.16);
        }

        .results-badge {
            background: rgba(54, 134, 252, 0.12);
            color: var(--primary-color);
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
        }

        .listing-page-card {
            border-radius: 22px;
        }

        @media (max-width: 1199px) {
            .listing-map-box {
                height: 360px;
            }
        }
    </style>
@endpush

@push('script')
    <script>
        $(document).on('change', '#search,#province,#city,#barangay,#bed_room,#bath_room,#kitchen', function() {
            $('#searchForm').submit();
        });
    </script>

    <script src='https://api.mapbox.com/mapbox.js/v3.3.1/mapbox.js'></script>
    <script src='https://api.mapbox.com/mapbox.js/plugins/leaflet-markercluster/v1.0.0/leaflet.markercluster.js'></script>
    <script>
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
            window.map.fitBounds(window.markers.getBounds());
        }
    </script>
@endpush
