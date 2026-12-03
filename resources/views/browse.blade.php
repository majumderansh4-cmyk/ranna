@extends('layouts.public')

@section('title', 'Browse home kitchens near you — Ranna Bari')
@section('meta_description', 'Discover verified home cooks and neighbourhood restaurants across Kolkata. Filter by distance, cuisine and kitchen type.')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
@endpush

@section('content')
    <div class="container py-4 py-lg-5">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <span class="eyebrow">Discover</span>
                <h1 class="section-title mb-1">Kitchens near you</h1>
                <p class="text-muted-2 mb-0">
                    {{ $providers->count() }} verified kitchen{{ $providers->count() === 1 ? '' : 's' }}
                    @if ($lat !== null && $lng !== null)
                        · sorted by distance from your location
                    @endif
                </p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <button class="btn btn-soft" type="button" data-geolocate="{{ route('browse') }}">
                    <i class="bi bi-crosshair me-1"></i> Use my location
                </button>
                @if ($lat !== null)
                    <a href="{{ route('browse') }}" class="btn btn-soft"><i class="bi bi-x-circle me-1"></i> Clear location</a>
                @endif
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2 mb-4">
            <a href="{{ route('browse', request()->only(['lat', 'lng'])) }}" class="chip {{ ! $type ? 'active' : '' }}">All kitchens</a>
            <a href="{{ route('browse', array_merge(request()->only(['lat', 'lng']), ['type' => 'cook'])) }}" class="chip {{ $type === 'cook' ? 'active' : '' }}">
                <i class="bi bi-house-heart"></i> Home cooks
            </a>
            <a href="{{ route('browse', array_merge(request()->only(['lat', 'lng']), ['type' => 'restaurant'])) }}" class="chip {{ $type === 'restaurant' ? 'active' : '' }}">
                <i class="bi bi-shop"></i> Restaurants
            </a>
        </div>

        <div class="card-rb mb-4 overflow-hidden">
            <div id="browseMap" class="map-box" style="border:0; border-radius:0"></div>
        </div>

        <div class="row g-4">
            @forelse ($providers as $row)
                <div class="col-md-6 col-lg-4">
                    <x-provider-card :row="$row" :map="true" />
                </div>
            @empty
                <div class="col-12">
                    <div class="card-rb">
                        <x-empty
                            icon="🧭"
                            title="No kitchens match this filter"
                            text="Try clearing the filter or searching from another area of Kolkata."
                            :action-route="route('browse')"
                            action-label="Reset filters"
                        />
                    </div>
                </div>
            @endforelse
        </div>

        @if ($providers->isNotEmpty())
            <div class="card-rb mt-4">
                <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="small text-muted-2">
                        <i class="bi bi-info-circle me-1"></i>
                        Distances use straight-line Haversine measurement from the kitchen's service area. Actual delivery routes may differ.
                    </div>
                    <a href="{{ route('how') }}" class="btn btn-soft btn-sm">How delivery works</a>
                </div>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        (function () {
            @php
                $mapProviders = $providers->map(fn ($row) => [
                    'name' => $row['name'],
                    'type' => $row['type'],
                    'lat' => (float) $row['profile']->latitude,
                    'lng' => (float) $row['profile']->longitude,
                    'url' => route('providers.show', $row['user']),
                    'rating' => $row['rating'],
                    'distance' => $row['distance'],
                ])->filter(fn ($row) => $row['lat'] && $row['lng'])->values();
            @endphp
            const providers = @json($mapProviders);

            const center = @json($lat !== null && $lng !== null ? [(float) $lat, (float) $lng] : [22.5726, 88.3639]);
            const hasLocation = @json($lat !== null && $lng !== null);

            const map = L.map('browseMap', { scrollWheelZoom: false }).setView(center, hasLocation ? 13 : 12);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors',
            }).addTo(map);

            if (hasLocation) {
                L.circleMarker(center, {
                    radius: 8, color: '#14532d', fillColor: '#f59e0b', fillOpacity: 1, weight: 3,
                }).addTo(map).bindPopup('<strong>You are here</strong>');
            }

            const markers = [];

            providers.forEach((provider) => {
                const icon = L.divIcon({
                    className: '',
                    html: `<div style="background:${provider.type === 'restaurant' ? '#c2410c' : '#14532d'};color:#fff;border-radius:12px;padding:6px 9px;font-weight:800;font-size:12px;box-shadow:0 6px 16px rgba(0,0,0,.25);white-space:nowrap">${provider.type === 'restaurant' ? '🍛' : '🍲'} ₹</div>`,
                    iconSize: [30, 30],
                    iconAnchor: [15, 15],
                });

                const marker = L.marker([provider.lat, provider.lng], { icon }).addTo(map);
                marker.bindPopup(`
                    <div style="min-width:180px">
                        <strong>${provider.name}</strong><br>
                        <span style="color:#78716c;font-size:12px">${provider.type === 'restaurant' ? 'Restaurant' : 'Home cook'} · ★ ${provider.rating}</span><br>
                        ${provider.distance !== null ? `<span style="font-size:12px">${provider.distance} km away</span><br>` : ''}
                        <a href="${provider.url}" style="color:#166534;font-weight:700;font-size:12px">View menu →</a>
                    </div>
                `);
                markers.push(marker);
            });

            if (markers.length) {
                map.fitBounds(L.featureGroup(markers).getBounds().pad(0.2));
            }
        })();
    </script>
@endpush
