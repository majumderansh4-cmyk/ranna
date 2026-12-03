@extends('layouts.app')

@section('title', 'Order '.$order->order_number)
@section('heading', 'Order '.$order->order_number)
@section('subtitle', $order->provider->providerName().' · '.$order->scheduled_date->format('D, d M Y').' · '.$order->meal_period->label())

@section('actions')
    <a href="{{ route('customer.orders.index') }}" class="btn btn-soft"><i class="bi bi-arrow-left me-1"></i> All orders</a>
@endsection

@section('content')
    @php
        $assignment = $order->deliveryAssignment;
        $latest = $assignment?->latestLocation;
        $destLat = $order->address?->latitude;
        $destLng = $order->address?->longitude;
        $timeline = $order->timeline();
        $payment = $order->payments->firstWhere('status', \App\Support\Enums\PaymentStatus::Pending) ?? $order->payments->last();
    @endphp

    @if (in_array($order->status, [\App\Support\Enums\OrderStatus::Cancelled, \App\Support\Enums\OrderStatus::Rejected], true))
        <div class="alert alert-danger d-flex gap-2">
            <i class="bi bi-x-octagon-fill fs-5"></i>
            <div>
                <div class="fw-bold">This order was {{ $order->status->label() }}</div>
                @if ($order->cancellation_reason)
                    <div class="small">{{ $order->cancellation_reason }}</div>
                @endif
            </div>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card-rb mb-4">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h2 class="h5 mb-0">Order progress</h2>
                        <x-status-badge :status="$order->status" />
                    </div>

                    <ul class="timeline mb-0">
                        @foreach ($timeline as $statusValue => $at)
                            @php
                                $statusEnum = \App\Support\Enums\OrderStatus::from($statusValue);
                                $isDone = $at !== null;
                                $isCurrent = $order->status->value === $statusValue;
                            @endphp
                            <li class="{{ $isDone ? 'done' : '' }} {{ $isCurrent ? 'current' : '' }}">
                                <div class="t-label">{{ $statusEnum->label() }}</div>
                                <div class="t-time">{{ $at ? $at->format('d M, h:i A') : 'Waiting' }}</div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            <div class="card-rb mb-4">
                <div class="card-body">
                    <h2 class="h5 mb-3">Your dishes</h2>
                    @foreach ($order->items as $item)
                        <div class="d-flex justify-content-between gap-3 py-2 soft-divider">
                            <div>
                                <div class="fw-semibold">{{ $item->quantity }} × {{ $item->item_name }}</div>
                                @if ($item->description)
                                    <div class="small text-muted-2">{{ $item->description }}</div>
                                @endif
                            </div>
                            <div class="fw-bold">₹{{ number_format($item->line_total) }}</div>
                        </div>
                    @endforeach

                    <div class="mt-3">
                        <div class="d-flex justify-content-between py-1"><span class="text-muted-2">Subtotal</span><span>₹{{ number_format($order->subtotal) }}</span></div>
                        <div class="d-flex justify-content-between py-1"><span class="text-muted-2">Delivery</span><span>{{ $order->delivery_fee > 0 ? '₹'.number_format($order->delivery_fee) : 'Free' }}</span></div>
                        <div class="d-flex justify-content-between py-1"><span class="text-muted-2">Platform fee</span><span>₹{{ number_format($order->platform_fee) }}</span></div>
                        <div class="d-flex justify-content-between py-2 fw-bold fs-5"><span>Total</span><span>₹{{ number_format($order->total) }}</span></div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-md-6">
                    <div class="card-rb h-100">
                        <div class="card-body">
                            <h2 class="h6 text-uppercase text-muted-2 mb-3">Delivering to</h2>
                            @if ($order->address)
                                <div class="fw-bold">{{ $order->address->recipient_name }}</div>
                                <div class="small text-muted-2">{{ $order->address->phone }}</div>
                                <div class="small mt-2">{{ $order->address->fullAddress() }}</div>
                            @else
                                <p class="text-muted-2 small mb-0">Address was removed.</p>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card-rb h-100">
                        <div class="card-body">
                            <h2 class="h6 text-uppercase text-muted-2 mb-3">Payment</h2>
                            <div class="d-flex justify-content-between align-items-center">
                                <span>{{ $order->payment_method->label() }}</span>
                                <x-status-badge :status="$order->payment_status" />
                            </div>
                            @if ($order->notes)
                                <hr class="hr-soft">
                                <div class="small text-muted-2">Note to cook</div>
                                <div class="small">{{ $order->notes }}</div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            @if ($order->canBeReviewed())
                <div class="card-rb mt-4">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Rate this meal</h2>
                        <form method="POST" action="{{ route('customer.orders.review', $order) }}">
                            @csrf
                            <div class="row g-3">
                                <div class="col-sm-4">
                                    <label class="form-label">Food</label>
                                    <select name="food_rating" class="form-select" required>
                                        @for ($i = 5; $i >= 1; $i--)<option value="{{ $i }}" @selected($i === 5)>{{ $i }} ★</option>@endfor
                                    </select>
                                </div>
                                <div class="col-sm-4">
                                    <label class="form-label">Cook &amp; care</label>
                                    <select name="cook_rating" class="form-select" required>
                                        @for ($i = 5; $i >= 1; $i--)<option value="{{ $i }}" @selected($i === 5)>{{ $i }} ★</option>@endfor
                                    </select>
                                </div>
                                <div class="col-sm-4">
                                    <label class="form-label">Delivery</label>
                                    <select name="delivery_rating" class="form-select">
                                        <option value="">Skip</option>
                                        @for ($i = 5; $i >= 1; $i--)<option value="{{ $i }}">{{ $i }} ★</option>@endfor
                                    </select>
                                </div>
                            </div>
                            <div class="mt-3">
                                <label class="form-label">Your review</label>
                                <textarea name="comment" rows="3" class="form-control" maxlength="1000" placeholder="What did you love? What could be better?"></textarea>
                            </div>
                            <button type="submit" class="btn btn-rb mt-3">Submit review</button>
                        </form>
                    </div>
                </div>
            @elseif ($order->review)
                <div class="card-rb mt-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h2 class="h5 mb-0">Your review</h2>
                            <x-stars :rating="$order->review->overall_rating" />
                        </div>
                        @if ($order->review->comment)
                            <p class="text-muted-2 mb-0">{{ $order->review->comment }}</p>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-4">
            <div
                id="trackingRoot"
                class="card-rb mb-4"
                data-order-id="{{ $order->id }}"
                data-assignment-id="{{ $assignment?->id }}"
                data-tracking-url="{{ route('api.orders.tracking', $order) }}"
                data-pusher-key="{{ config('broadcasting.default') === 'pusher' ? config('broadcasting.connections.pusher.key') : '' }}"
                data-pusher-cluster="{{ config('broadcasting.connections.pusher.options.cluster', 'ap2') }}"
                data-pusher-scheme="{{ config('broadcasting.connections.pusher.options.scheme', 'https') }}"
                data-destination-lat="{{ $destLat }}"
                data-destination-lng="{{ $destLng }}"
                data-lat="{{ $latest?->latitude }}"
                data-lng="{{ $latest?->longitude }}"
            >
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h2 class="h5 mb-0">Live tracking</h2>
                        <span class="badge-soft success" data-track-status>{{ $order->status->label() }}</span>
                    </div>

                    <div class="small text-muted-2 mb-3">
                        <div>Status: <span class="fw-bold text-dark" data-track-label>{{ $order->status->label() }}</span></div>
                        @if ($assignment)
                            <div>Partner: <span class="fw-bold text-dark" data-track-partner>{{ $assignment->deliveryPartner?->name }}{{ $assignment->deliveryPartner?->phone ? ' · '.$assignment->deliveryPartner->phone : '' }}</span></div>
                        @else
                            <div>Partner: <span class="fw-bold text-dark" data-track-partner>Not assigned yet</span></div>
                        @endif
                        <div class="mt-1" data-track-updated>
                            @if ($latest)
                                Updated {{ $latest->recorded_at?->format('h:i A') }}
                            @else
                                Waiting for the delivery partner to go online
                            @endif
                        </div>
                    </div>

                    <div id="trackingMap" class="map-box" style="height:250px"></div>

                    <p class="small text-muted-2 mt-3 mb-0">
                        <i class="bi bi-info-circle me-1"></i>
                        Live location needs the delivery partner's browser GPS. If they deny location access, this map shows the last known point only.
                    </p>
                </div>
            </div>

            @if ($payment && $order->payment_status === \App\Support\Enums\PaymentStatus::Pending)
                <div class="card-rb mb-4">
                    <div class="card-body">
                        <h2 class="h6 text-uppercase text-muted-2 mb-3">Complete payment</h2>
                        @if ($order->payment_method === \App\Support\Enums\PaymentMethod::Upi)
                            <p class="small text-muted-2">
                                Pay <strong>₹{{ number_format($order->total) }}</strong> to
                                <span class="fw-bold">{{ $upiId ?? 'rannabari@upi' }}</span>.
                            </p>
                            <button type="button" class="btn btn-soft btn-sm mb-3" data-copy="{{ $upiId ?? 'rannabari@upi' }}">
                                <i class="bi bi-clipboard me-1"></i> Copy UPI ID
                            </button>
                            <form method="POST" action="{{ route('customer.orders.upi', $order) }}">
                                @csrf
                                <label class="form-label">UPI transaction reference</label>
                                <input type="text" name="upi_transaction_id" class="form-control mb-2" placeholder="e.g. 4231XXXXXXXX" required>
                                <button type="submit" class="btn btn-rb w-100">Submit for verification</button>
                            </form>
                        @else
                            <p class="small text-muted-2 mb-0">
                                <i class="bi bi-cash-coin me-1"></i>
                                Please keep <strong>₹{{ number_format($order->total) }}</strong> ready for the delivery partner.
                            </p>
                        @endif
                    </div>
                </div>
            @endif

            @if (in_array($order->status, [\App\Support\Enums\OrderStatus::Pending, \App\Support\Enums\OrderStatus::Accepted], true))
                <form method="POST" action="{{ route('customer.orders.cancel', $order) }}" data-confirm="Cancel this order? The kitchen may have started cooking.">
                    @csrf
                    <button type="submit" class="btn btn-soft w-100 text-danger"><i class="bi bi-x-circle me-1"></i> Cancel order</button>
                </form>
            @endif

            <div class="card-rb mt-4">
                <div class="card-body">
                    <div class="small text-muted-2">Need help?</div>
                    <a href="{{ route('customer.support.create') }}" class="fw-bold">Open a support ticket <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
@endpush

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    @if (config('broadcasting.default') === 'pusher' && config('broadcasting.connections.pusher.key'))
        <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.16.1/dist/echo.iife.js"></script>
        <script>
            window.Echo = new Echo({
                broadcaster: 'pusher',
                key: '{{ config('broadcasting.connections.pusher.key') }}',
                cluster: '{{ config('broadcasting.connections.pusher.options.cluster', 'ap2') }}',
                forceTLS: true,
                authEndpoint: '{{ url('/broadcasting/auth') }}',
                auth: { headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content } },
            });
        </script>
    @endif
    <script src="{{ asset('assets/js/tracking.js') }}"></script>
@endpush
