@extends('layouts.app')

@section('title', 'Kitchen dashboard')
@section('heading', 'Namaskar, '.auth()->user()->providerName())
@section('subtitle', $profile?->is_verified ? 'Your kitchen is verified and visible to customers.' : 'Your kitchen is pending verification. You can still prepare your menu.')

@section('actions')
    <a href="{{ route('provider.menus.index') }}" class="btn btn-rb"><i class="bi bi-plus-lg me-1"></i> Manage menus</a>
@endsection

@section('content')
    @unless ($profile?->is_verified)
        <div class="alert alert-warning d-flex gap-2 align-items-start">
            <i class="bi bi-shield-exclamation fs-5"></i>
            <div>
                <div class="fw-bold">Verification pending</div>
                <div class="small">Our team reviews every kitchen before it goes live. Complete your profile and keep your menu ready — you will appear in search once approved.</div>
                <a href="{{ route('provider.profile.edit') }}" class="small fw-bold">Complete kitchen profile</a>
            </div>
        </div>
    @endunless

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="label">Pending orders</div>
                        <div class="value">{{ $pendingCount }}</div>
                        <div class="hint">Waiting for your confirmation</div>
                    </div>
                    <div class="stat-icon saffron"><i class="bi bi-hourglass-split"></i></div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="label">Today's earnings</div>
                        <div class="value">₹{{ number_format($todayEarnings) }}</div>
                        <div class="hint">{{ $todayOrders->count() }} order(s) scheduled today</div>
                    </div>
                    <div class="stat-icon"><i class="bi bi-cash-coin"></i></div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="label">This month</div>
                        <div class="value">₹{{ number_format($monthEarnings) }}</div>
                        <div class="hint">₹{{ number_format($totalEarnings) }} all time</div>
                    </div>
                    <div class="stat-icon terracotta"><i class="bi bi-graph-up-arrow"></i></div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="label">Meals delivered</div>
                        <div class="value">{{ $deliveredCount }}</div>
                        <div class="hint">Thank you for feeding the neighbourhood</div>
                    </div>
                    <div class="stat-icon blue"><i class="bi bi-bag-check"></i></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card-rb mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 mb-0">Today's orders</h2>
                        <a href="{{ route('provider.orders.index') }}" class="small fw-bold">All orders <i class="bi bi-arrow-right"></i></a>
                    </div>

                    @forelse ($todayOrders as $order)
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 py-3 soft-divider">
                            <div class="min-w-0">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="fw-bold">{{ $order->order_number }}</span>
                                    <x-status-badge :status="$order->status" />
                                </div>
                                <div class="small text-muted-2">
                                    {{ $order->customer?->name }} · {{ $order->meal_period->label() }} · {{ $order->items->sum('quantity') }} item(s)
                                </div>
                                @if ($order->scheduled_date)
                                    <div class="small text-muted-2"><i class="bi bi-clock me-1"></i>{{ $order->scheduled_date->format('D, d M') }}</div>
                                @endif
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="fw-bold">₹{{ number_format($order->subtotal) }}</span>
                                @if ($order->status === \App\Support\Enums\OrderStatus::Pending)
                                    <form method="POST" action="{{ route('provider.orders.transition', [$order, 'accept']) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-rb btn-sm">Accept</button>
                                    </form>
                                    <form method="POST" action="{{ route('provider.orders.transition', [$order, 'reject']) }}" data-confirm="Reject this order?">
                                        @csrf
                                        <button type="submit" class="btn btn-soft btn-sm text-danger">Reject</button>
                                    </form>
                                @elseif ($order->status === \App\Support\Enums\OrderStatus::Accepted)
                                    <form method="POST" action="{{ route('provider.orders.transition', [$order, 'preparing']) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-rb btn-sm">Start cooking</button>
                                    </form>
                                @elseif ($order->status === \App\Support\Enums\OrderStatus::Preparing)
                                    <form method="POST" action="{{ route('provider.orders.transition', [$order, 'ready']) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-rb btn-sm">Mark ready</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <x-empty icon="🍳" title="No orders today" text="Publish a menu to start receiving orders from your neighbourhood." :action-route="route('provider.menus.index')" action-label="Create a menu" />
                    @endforelse
                </div>
            </div>

            <div class="card-rb">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 mb-0">Last 7 days</h2>
                        <span class="small text-muted-2">Orders and earnings</span>
                    </div>
                    <canvas id="providerChart" height="190"></canvas>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card-rb mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 mb-0">Today's menu</h2>
                        <a href="{{ route('provider.menus.index') }}" class="small fw-bold">Manage</a>
                    </div>

                    @if ($todayMenu)
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="badge-soft {{ $todayMenu->is_published ? 'success' : 'warning' }}">{{ $todayMenu->is_published ? 'Published' : 'Draft' }}</span>
                            <span class="badge-soft"><i class="bi bi-{{ $todayMenu->meal_period->icon() }} me-1"></i>{{ $todayMenu->meal_period->label() }}</span>
                        </div>
                        <div class="fw-bold">{{ $todayMenu->title }}</div>
                        <div class="small text-muted-2 mb-3">{{ $todayMenu->items->count() }} dish(es)</div>
                        @foreach ($todayMenu->items->take(4) as $item)
                            <div class="d-flex justify-content-between small py-1">
                                <span class="text-truncate">{{ $item->name }}</span>
                                <span class="fw-bold">₹{{ number_format($item->price) }}</span>
                            </div>
                        @endforeach
                        <a href="{{ route('provider.menus.show', $todayMenu) }}" class="btn btn-outline-rb btn-sm w-100 mt-3">Open menu</a>
                    @else
                        <p class="small text-muted-2">You have not created a menu for today.</p>
                        <a href="{{ route('provider.menus.index') }}" class="btn btn-rb btn-sm w-100">Create today's menu</a>
                    @endif
                </div>
            </div>

            <div class="card-rb mb-4">
                <div class="card-body">
                    <h2 class="h5 mb-3">Latest reviews</h2>
                    @forelse ($recentReviews as $review)
                        <div class="pb-3 mb-3" style="border-bottom: 1px dashed var(--rb-line)">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="small fw-bold">{{ $review->customer?->name ?? 'Customer' }}</span>
                                <x-stars :rating="$review->overall_rating" />
                            </div>
                            @if ($review->comment)
                                <p class="small text-muted-2 mt-1 mb-0">{{ \Illuminate\Support\Str::limit($review->comment, 90) }}</p>
                            @endif
                        </div>
                    @empty
                        <p class="small text-muted-2 mb-0">Reviews will appear after your first delivered order.</p>
                    @endforelse
                </div>
            </div>

            <div class="card-rb">
                <div class="card-body">
                    <h2 class="h6 text-uppercase text-muted-2 mb-3">Quick links</h2>
                    <div class="d-grid gap-2">
                        <a href="{{ route('provider.requests.index') }}" class="btn btn-soft"><i class="bi bi-chat-square-text me-1"></i> Special requests</a>
                        <a href="{{ route('provider.earnings.index') }}" class="btn btn-soft"><i class="bi bi-graph-up-arrow me-1"></i> Earnings &amp; payouts</a>
                        @if (auth()->user()->isCook())
                            <a href="{{ route('provider.leaves.index') }}" class="btn btn-soft"><i class="bi bi-calendar-x me-1"></i> Plan leave</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <script>
        (function () {
            const ctx = document.getElementById('providerChart');
            if (!ctx || typeof Chart === 'undefined') return;

            const data = @json($chart);

            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: data.map((row) => row.label),
                    datasets: [
                        {
                            label: 'Earnings (₹)',
                            data: data.map((row) => row.earnings),
                            backgroundColor: 'rgba(20, 83, 45, .8)',
                            borderRadius: 8,
                            yAxisID: 'y',
                        },
                        {
                            label: 'Orders',
                            data: data.map((row) => row.orders),
                            type: 'line',
                            borderColor: '#f59e0b',
                            backgroundColor: '#f59e0b',
                            tension: .35,
                            yAxisID: 'y1',
                        },
                    ],
                },
                options: {
                    responsive: true,
                    plugins: { legend: { position: 'bottom' } },
                    scales: {
                        y: { beginAtZero: true, ticks: { callback: (value) => '₹' + value } },
                        y1: { beginAtZero: true, position: 'right', grid: { display: false }, ticks: { precision: 0 } },
                    },
                },
            });
        })();
    </script>
@endpush
