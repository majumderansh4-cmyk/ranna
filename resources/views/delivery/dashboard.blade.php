@extends('layouts.app')

@section('title', 'Delivery dashboard')
@section('heading', 'Namaskar, '.auth()->user()->name)
@section('subtitle', $profile?->is_available ? 'You are online and can receive delivery offers.' : 'You are offline. Go online when you are ready to deliver.')

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="label">Delivered today</div>
                        <div class="value">{{ $completedToday }}</div>
                        <div class="hint">{{ $recent->count() }} recent in your history</div>
                    </div>
                    <div class="stat-icon blue"><i class="bi bi-bag-check"></i></div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="label">Today's earnings</div>
                        <div class="value">₹{{ number_format($todayEarnings) }}</div>
                        <div class="hint">Delivery charges credited</div>
                    </div>
                    <div class="stat-icon"><i class="bi bi-cash-coin"></i></div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="label">All-time earnings</div>
                        <div class="value">₹{{ number_format($totalEarnings) }}</div>
                        <div class="hint">Across all completed deliveries</div>
                    </div>
                    <div class="stat-icon terracotta"><i class="bi bi-wallet2"></i></div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="label">Availability</div>
                        <div class="value" style="font-size:1.2rem">{{ $profile?->is_available ? 'Online' : 'Offline' }}</div>
                        <div class="hint">{{ $profile?->vehicle_type ? ucfirst($profile->vehicle_type) : 'Add a vehicle' }}</div>
                    </div>
                    <div class="stat-icon {{ $profile?->is_available ? '' : 'saffron' }}"><i class="bi bi-toggle-{{ $profile?->is_available ? 'on' : 'off' }}"></i></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-8">
            @if ($activeAssignment)
                @php
                    $order = $activeAssignment->order;
                    $provider = $order->provider;
                @endphp
                <div class="card-rb mb-4" style="border: 2px solid var(--rb-green)">
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                            <div>
                                <div class="text-uppercase small text-muted-2 fw-bold">Active delivery</div>
                                <h2 class="h4 mb-0">{{ $order->order_number }}</h2>
                            </div>
                            <x-status-badge :status="$activeAssignment->status" />
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="p-3 rounded-4 h-100" style="background: var(--rb-cream)">
                                    <div class="small text-muted-2 text-uppercase fw-bold mb-1">Pickup from</div>
                                    <div class="fw-bold">{{ $provider?->providerName() }}</div>
                                    <div class="small text-muted-2">{{ $provider?->providerProfile()?->address }}</div>
                                    @if ($provider?->phone)
                                        <a href="tel:{{ $provider->phone }}" class="small fw-bold"><i class="bi bi-telephone me-1"></i>{{ $provider->phone }}</a>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3 rounded-4 h-100" style="background: var(--rb-cream)">
                                    <div class="small text-muted-2 text-uppercase fw-bold mb-1">Deliver to</div>
                                    <div class="fw-bold">{{ $order->customer?->name }}</div>
                                    <div class="small text-muted-2">{{ $order->address?->fullAddress() }}</div>
                                    @if ($order->customer?->phone)
                                        <a href="tel:{{ $order->customer->phone }}" class="small fw-bold"><i class="bi bi-telephone me-1"></i>{{ $order->customer->phone }}</a>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-3 small text-muted-2 mt-3">
                            <span><i class="bi bi-{{ $order->meal_period->icon() }} me-1"></i>{{ $order->meal_period->label() }}</span>
                            <span><i class="bi bi-calendar3 me-1"></i>{{ $order->scheduled_date?->format('D, d M') }}</span>
                            @if ($activeAssignment->distance_km)
                                <span><i class="bi bi-signpost me-1"></i>{{ number_format($activeAssignment->distance_km, 1) }} km</span>
                            @endif
                            <span><i class="bi bi-cash me-1"></i>Earning ₹{{ number_format($activeAssignment->earning ?? 0) }}</span>
                            <span><i class="bi bi-credit-card me-1"></i>{{ $order->payment_method->label() }}</span>
                        </div>

                        <hr class="hr-soft">

                        <div class="d-flex flex-wrap gap-2 align-items-center">
                            @if ($activeAssignment->status === \App\Support\Enums\AssignmentStatus::Accepted)
                                <form method="POST" action="{{ route('delivery.assignments.pickup', $activeAssignment) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-rb"><i class="bi bi-box-seam me-1"></i> Confirm pickup</button>
                                </form>
                            @endif

                            @if (in_array($activeAssignment->status, [\App\Support\Enums\AssignmentStatus::Accepted, \App\Support\Enums\AssignmentStatus::PickedUp], true))
                                <button type="button" class="btn btn-soft" data-share-location data-url="{{ route('delivery.assignments.location', $activeAssignment) }}">
                                    <i class="bi bi-geo-alt me-1"></i> Start live location
                                </button>
                                <form method="POST" action="{{ route('delivery.assignments.complete', $activeAssignment) }}" data-confirm="Confirm the order was handed to the customer?">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-rb"><i class="bi bi-check2-circle me-1"></i> Mark delivered</button>
                                </form>
                            @endif

                            <a href="{{ route('delivery.assignments.index') }}" class="btn btn-soft ms-auto">All deliveries</a>
                        </div>

                        <div class="small text-muted-2 mt-2" data-location-status>
                            Location sharing uses your browser GPS. Keep this tab open while the delivery is active.
                        </div>
                    </div>
                </div>
            @else
                <div class="card-rb mb-4">
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                            <div>
                                <h2 class="h5 mb-1">{{ $profile?->is_available ? 'Waiting for your next delivery' : 'You are offline' }}</h2>
                                <p class="small text-muted-2 mb-0">
                                    {{ $profile?->is_available
                                        ? 'When admin assigns an order near you, it will appear here and you will be notified.'
                                        : 'Toggle online to start receiving delivery assignments from kitchens near you.' }}
                                </p>
                            </div>
                            <form method="POST" action="{{ route('delivery.availability.toggle') }}">
                                @csrf
                                <button type="submit" class="btn {{ $profile?->is_available ? 'btn-soft' : 'btn-rb' }}">
                                    {{ $profile?->is_available ? 'Go offline' : 'Go online' }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endif

            <div class="card-rb mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 mb-0">Offered to you</h2>
                        <span class="badge-soft">{{ $offered->count() }}</span>
                    </div>

                    @forelse ($offered as $assignment)
                        <div class="py-3 soft-divider">
                            <div class="d-flex flex-wrap justify-content-between gap-2">
                                <div>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <span class="fw-bold">{{ $assignment->order->order_number }}</span>
                                        <x-status-badge :status="$assignment->status" />
                                    </div>
                                    <div class="small text-muted-2">
                                        {{ $assignment->order->provider?->providerName() }} → {{ $assignment->order->customer?->name }}
                                    </div>
                                    <div class="small text-muted-2">
                                        {{ $assignment->order->address?->area }} · {{ $assignment->order->meal_period->label() }}
                                        @if ($assignment->distance_km)
                                            · {{ number_format($assignment->distance_km, 1) }} km
                                        @endif
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold">₹{{ number_format($assignment->earning ?? 0) }}</div>
                                    <form method="POST" action="{{ route('delivery.assignments.accept', $assignment) }}" class="mt-1">
                                        @csrf
                                        <button type="submit" class="btn btn-rb btn-sm">Accept</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="small text-muted-2 mb-0">No new offers right now.</p>
                    @endforelse
                </div>
            </div>

            <div class="card-rb">
                <div class="card-body">
                    <h2 class="h5 mb-3">Last 7 days</h2>
                    <canvas id="deliveryChart" height="170"></canvas>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card-rb mb-4">
                <div class="card-body">
                    <h2 class="h5 mb-3">Recent deliveries</h2>
                    @forelse ($recent as $assignment)
                        <div class="d-flex justify-content-between align-items-start py-2 soft-divider">
                            <div>
                                <div class="fw-semibold small">{{ $assignment->order?->order_number }}</div>
                                <div class="small text-muted-2">{{ $assignment->delivered_at?->format('d M, h:i A') }}</div>
                            </div>
                            <span class="small fw-bold">₹{{ number_format($assignment->earning ?? 0) }}</span>
                        </div>
                    @empty
                        <p class="small text-muted-2 mb-0">Completed deliveries will appear here.</p>
                    @endforelse
                </div>
            </div>

            <div class="card-rb mb-4">
                <div class="card-body">
                    <h2 class="h6 text-uppercase text-muted-2 mb-3">Partner profile</h2>
                    <div class="d-flex justify-content-between py-2 soft-divider"><span class="text-muted-2 small">Vehicle</span><span class="small fw-bold">{{ $profile?->vehicle_type ? ucfirst($profile->vehicle_type) : '—' }}</span></div>
                    <div class="d-flex justify-content-between py-2 soft-divider"><span class="text-muted-2 small">Number</span><span class="small fw-bold">{{ $profile?->vehicle_number ?? '—' }}</span></div>
                    <div class="d-flex justify-content-between py-2 soft-divider"><span class="text-muted-2 small">Total deliveries</span><span class="small fw-bold">{{ $profile?->total_deliveries ?? 0 }}</span></div>
                    <div class="d-flex justify-content-between py-2"><span class="text-muted-2 small">Rating</span><span class="small fw-bold">{{ $profile?->rating_count ? number_format($profile->rating_avg, 1).' ('.$profile->rating_count.')' : 'New partner' }}</span></div>
                </div>
            </div>

            <div class="card-rb">
                <div class="card-body">
                    <h2 class="h6 text-uppercase text-muted-2 mb-3">Delivery tips</h2>
                    <ul class="small text-muted-2 ps-3 d-flex flex-column gap-2 mb-0">
                        <li>Confirm pickup only after the kitchen hands you the sealed bag.</li>
                        <li>Share live location after pickup so the customer can follow the route.</li>
                        <li>Call the customer if the address is hard to find — do not mark delivered early.</li>
                        <li>Delivery earnings are credited automatically when you complete the drop.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <script>
        (function () {
            const ctx = document.getElementById('deliveryChart');
            if (!ctx || typeof Chart === 'undefined') return;

            const rows = @json($chart);

            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: rows.map((row) => row.label),
                    datasets: [{
                        label: 'Earnings (₹)',
                        data: rows.map((row) => row.amount),
                        backgroundColor: 'rgba(20, 83, 45, .8)',
                        borderRadius: 8,
                    }],
                },
                options: {
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, ticks: { callback: (value) => '₹' + value } } },
                },
            });
        })();

        // Live location sharing for the active delivery.
        (function () {
            const button = document.querySelector('[data-share-location]');
            if (!button) return;

            const statusEl = document.querySelector('[data-location-status]');
            let timer = null;

            const setStatus = (text) => {
                if (statusEl) statusEl.textContent = text;
            };

            const push = (position) => {
                fetch(button.dataset.url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        latitude: position.coords.latitude,
                        longitude: position.coords.longitude,
                    }),
                })
                    .then((response) => response.json())
                    .then((data) => {
                        if (data.ok) {
                            setStatus('Live location shared at ' + new Date().toLocaleTimeString() + '.');
                        } else {
                            setStatus((data.errors && Object.values(data.errors).flat()[0]) || 'Could not share location.');
                        }
                    })
                    .catch(() => setStatus('Network error while sharing location.'));
            };

            button.addEventListener('click', () => {
                if (!navigator.geolocation) {
                    setStatus('This browser does not support location sharing.');
                    return;
                }

                button.disabled = true;
                button.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Sharing…';
                setStatus('Requesting GPS permission…');

                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        push(position);
                        timer = setInterval(() => {
                            navigator.geolocation.getCurrentPosition(push, () => {}, { enableHighAccuracy: true, timeout: 12000, maximumAge: 5000 });
                        }, 30000);
                        button.innerHTML = '<i class="bi bi-geo-alt-fill me-1"></i> Sharing live location';
                        button.classList.remove('btn-soft');
                        button.classList.add('btn-rb');
                    },
                    () => {
                        button.disabled = false;
                        button.innerHTML = '<i class="bi bi-geo-alt me-1"></i> Start live location';
                        setStatus('Location permission was denied. Enable it in your browser settings.');
                    },
                    { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
                );
            });

            window.addEventListener('beforeunload', () => {
                if (timer) clearInterval(timer);
            });
        })();
    </script>
@endpush
