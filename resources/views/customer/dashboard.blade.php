@extends('layouts.app')

@section('title', 'My dashboard')
@section('heading', 'Namaskar, '.auth()->user()->name)
@section('subtitle', 'Here is what is cooking around you today.')

@section('actions')
    <a href="{{ route('browse') }}" class="btn btn-rb"><i class="bi bi-search me-1"></i> Find food</a>
@endsection

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="label">Active orders</div>
                        <div class="value">{{ $activeOrders->count() }}</div>
                        <div class="hint">Being cooked or delivered</div>
                    </div>
                    <div class="stat-icon"><i class="bi bi-bag-check"></i></div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="label">Subscriptions</div>
                        <div class="value">{{ $subscriptions->count() }}</div>
                        <div class="hint">Active tiffin plans</div>
                    </div>
                    <div class="stat-icon saffron"><i class="bi bi-calendar2-week"></i></div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="label">All orders</div>
                        <div class="value">{{ $recentOrders->count() }}</div>
                        <div class="hint">Recent activity</div>
                    </div>
                    <div class="stat-icon terracotta"><i class="bi bi-receipt"></i></div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="label">Delivery address</div>
                        <div class="value" style="font-size:1rem; line-height:1.3">{{ $address?->label ?? 'Add one' }}</div>
                        <div class="hint text-truncate">{{ $address?->area ?? 'No address saved yet' }}</div>
                    </div>
                    <div class="stat-icon blue"><i class="bi bi-geo-alt"></i></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card-rb mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 mb-0">Live orders</h2>
                        <a href="{{ route('customer.orders.index') }}" class="small fw-bold">All orders <i class="bi bi-arrow-right"></i></a>
                    </div>

                    @forelse ($activeOrders as $order)
                        <a href="{{ route('customer.orders.show', $order) }}" class="d-flex justify-content-between align-items-center gap-3 py-3 soft-divider text-reset">
                            <div class="d-flex align-items-center gap-3 min-w-0">
                                <span class="dish-emoji">{{ $order->provider->isRestaurant() ? '🍛' : '🍲' }}</span>
                                <div class="min-w-0">
                                    <div class="fw-bold text-truncate">{{ $order->provider->providerName() }}</div>
                                    <div class="small text-muted-2 text-truncate">
                                        {{ $order->order_number }} · {{ $order->items->count() }} item{{ $order->items->count() === 1 ? '' : 's' }}
                                    </div>
                                </div>
                            </div>
                            <div class="text-end flex-shrink-0">
                                <x-status-badge :status="$order->status" />
                                <div class="small text-muted-2 mt-1">₹{{ number_format($order->total) }}</div>
                            </div>
                        </a>
                    @empty
                        <x-empty icon="🍽️" title="Nothing cooking right now" text="Find a kitchen near you and order your next meal." :action-route="route('browse')" action-label="Browse kitchens" />
                    @endforelse
                </div>
            </div>

            <div class="card-rb">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 mb-0">Recent orders</h2>
                    </div>
                    @forelse ($recentOrders as $order)
                        <a href="{{ route('customer.orders.show', $order) }}" class="d-flex justify-content-between align-items-center gap-3 py-2 text-reset">
                            <div class="min-w-0">
                                <div class="fw-semibold text-truncate">{{ $order->order_number }}</div>
                                <div class="small text-muted-2">{{ $order->provider->providerName() }} · {{ $order->scheduled_date->format('d M') }}</div>
                            </div>
                            <div class="text-end">
                                <x-status-badge :status="$order->status" />
                                <div class="small fw-bold mt-1">₹{{ number_format($order->total) }}</div>
                            </div>
                        </a>
                    @empty
                        <p class="text-muted-2 small mb-0">Your order history will appear here.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card-rb mb-4">
                <div class="card-body">
                    <h2 class="h5 mb-3">Quick actions</h2>
                    <div class="d-grid gap-2">
                        <a href="{{ route('customer.requests.create') }}" class="btn btn-outline-rb"><i class="bi bi-chat-square-text me-1"></i> Request a special dish</a>
                        <a href="{{ route('customer.subscriptions.create') }}" class="btn btn-soft"><i class="bi bi-calendar2-plus me-1"></i> Start a tiffin plan</a>
                        <a href="{{ route('customer.support.create') }}" class="btn btn-soft"><i class="bi bi-life-preserver me-1"></i> Get help with an order</a>
                    </div>
                </div>
            </div>

            <div class="card-rb">
                <div class="card-body">
                    <h2 class="h5 mb-3">Recommended for you</h2>
                    @forelse ($recommended as $row)
                        <a href="{{ route('providers.show', $row['user']) }}" class="d-flex align-items-center gap-2 py-2 text-reset">
                            <span class="dish-emoji" style="width:38px;height:38px;font-size:1.1rem">{{ $row['type'] === 'restaurant' ? '🍛' : '🍲' }}</span>
                            <div class="min-w-0 flex-grow-1">
                                <div class="fw-semibold small text-truncate">{{ $row['name'] }}</div>
                                <div class="small text-muted-2 text-truncate">
                                    ★ {{ number_format($row['rating'], 1) }}
                                    @if ($row['distance'] !== null) · {{ number_format($row['distance'], 1) }} km @endif
                                </div>
                            </div>
                            <i class="bi bi-chevron-right text-muted-2"></i>
                        </a>
                    @empty
                        <p class="text-muted-2 small mb-0">Add a delivery address to see kitchens near you.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
