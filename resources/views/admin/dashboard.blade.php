@extends('layouts.app')

@section('title', 'Admin dashboard')
@section('heading', 'Platform overview')
@section('subtitle', 'Live snapshot of orders, kitchens, money and support.')

@section('actions')
    <a href="{{ route('admin.orders.index') }}" class="btn btn-soft d-none d-md-inline-flex"><i class="bi bi-receipt me-1"></i> Orders</a>
    <a href="{{ route('admin.settings.index') }}" class="btn btn-rb"><i class="bi bi-sliders me-1"></i> Settings</a>
@endsection

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="label">Orders today</div>
                        <div class="value">{{ $stats['orders_today'] }}</div>
                        <div class="hint">{{ $stats['delivered_today'] }} delivered today</div>
                    </div>
                    <div class="stat-icon"><i class="bi bi-bag-check"></i></div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="label">GMV (delivered)</div>
                        <div class="value">₹{{ number_format($stats['gmv']) }}</div>
                        <div class="hint">Platform revenue ₹{{ number_format($stats['platform_revenue']) }}</div>
                    </div>
                    <div class="stat-icon saffron"><i class="bi bi-graph-up-arrow"></i></div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="label">Active subscriptions</div>
                        <div class="value">{{ $stats['active_subscriptions'] }}</div>
                        <div class="hint">{{ $stats['customers'] }} customers on the platform</div>
                    </div>
                    <div class="stat-icon terracotta"><i class="bi bi-calendar2-week"></i></div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="label">Open tickets</div>
                        <div class="value">{{ $stats['open_tickets'] }}</div>
                        <div class="hint">{{ $stats['pending_verifications'] }} kitchen(s) awaiting verification</div>
                    </div>
                    <div class="stat-icon blue"><i class="bi bi-life-preserver"></i></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card-rb mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 mb-0">Last 7 days</h2>
                        <div class="d-flex gap-3 small text-muted-2">
                            <span><i class="bi bi-circle-fill me-1" style="color: var(--rb-green)"></i>Revenue</span>
                            <span><i class="bi bi-circle-fill me-1" style="color: var(--rb-saffron)"></i>Commission</span>
                        </div>
                    </div>
                    <canvas id="adminChart" height="180"></canvas>
                </div>
            </div>

            <div class="card-rb mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 mb-0">Recent orders</h2>
                        <a href="{{ route('admin.orders.index') }}" class="small fw-bold">All orders <i class="bi bi-arrow-right"></i></a>
                    </div>

                    <div class="table-responsive">
                        <table class="table-rb">
                            <thead>
                                <tr>
                                    <th>Order</th>
                                    <th>Customer</th>
                                    <th>Kitchen</th>
                                    <th>Status</th>
                                    <th class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($recentOrders as $order)
                                    <tr>
                                        <td>
                                            <div class="small fw-bold">{{ $order->order_number }}</div>
                                            <div class="small text-muted-2">{{ $order->created_at->diffForHumans() }}</div>
                                        </td>
                                        <td class="small">{{ $order->customer?->name }}</td>
                                        <td class="small">{{ $order->provider?->providerName() }}</td>
                                        <td><x-status-badge :status="$order->status" /></td>
                                        <td class="text-end fw-bold">₹{{ number_format($order->total) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-muted-2 small py-4">No orders yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card-rb">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 mb-0">Top kitchens</h2>
                        <a href="{{ route('admin.providers.index') }}" class="small fw-bold">All kitchens <i class="bi bi-arrow-right"></i></a>
                    </div>

                    @forelse ($topProviders as $row)
                        <div class="d-flex justify-content-between align-items-center py-2 soft-divider">
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar-circle sm">{{ $row->provider?->initials() }}</span>
                                <div>
                                    <div class="small fw-bold">{{ $row->provider?->providerName() }}</div>
                                    <div class="small text-muted-2">{{ $row->orders_count }} delivered order(s)</div>
                                </div>
                            </div>
                            <span class="fw-bold">₹{{ number_format($row->revenue) }}</span>
                        </div>
                    @empty
                        <p class="small text-muted-2 mb-0">Ranking appears after the first deliveries.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card-rb mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 mb-0">Pending verification</h2>
                        <span class="badge-soft warning">{{ $stats['pending_verifications'] }}</span>
                    </div>

                    @forelse ($pendingProviders as $provider)
                        <div class="py-2 soft-divider">
                            <div class="fw-semibold small">{{ $provider->providerName() }}</div>
                            <div class="small text-muted-2">{{ $provider->email }}</div>
                            <div class="small text-muted-2">
                                {{ $provider->role->label() }}
                                · Joined {{ $provider->created_at->format('d M') }}
                            </div>
                            <form method="POST" action="{{ route('admin.providers.verify', $provider) }}" class="mt-2">
                                @csrf
                                <button type="submit" class="btn btn-rb btn-sm">Verify kitchen</button>
                            </form>
                        </div>
                    @empty
                        <p class="small text-muted-2 mb-0">Every kitchen is verified. Nice.</p>
                    @endforelse

                    <a href="{{ route('admin.providers.index', ['verified' => 'pending']) }}" class="btn btn-soft btn-sm w-100 mt-3">Review all</a>
                </div>
            </div>

            <div class="card-rb mb-4">
                <div class="card-body">
                    <h2 class="h5 mb-3">People</h2>
                    <div class="d-flex justify-content-between py-2 soft-divider"><span class="text-muted-2 small">Customers</span><span class="fw-bold">{{ $stats['customers'] }}</span></div>
                    <div class="d-flex justify-content-between py-2 soft-divider"><span class="text-muted-2 small">Kitchens</span><span class="fw-bold">{{ $stats['providers'] }}</span></div>
                    <div class="d-flex justify-content-between py-2 soft-divider"><span class="text-muted-2 small">Delivery partners</span><span class="fw-bold">{{ $stats['delivery'] }}</span></div>
                    <div class="d-flex justify-content-between py-2"><span class="text-muted-2 small">Open tickets</span><span class="fw-bold">{{ $stats['open_tickets'] }}</span></div>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-soft btn-sm w-100 mt-2">Manage users</a>
                </div>
            </div>

            <div class="card-rb">
                <div class="card-body">
                    <h2 class="h6 text-uppercase text-muted-2 mb-3">Quick actions</h2>
                    <div class="d-grid gap-2">
                        <a href="{{ route('admin.leaves.index') }}" class="btn btn-soft"><i class="bi bi-calendar-x me-1"></i> Cook leaves</a>
                        <a href="{{ route('admin.payments.index') }}" class="btn btn-soft"><i class="bi bi-credit-card me-1"></i> Verify UPI payments</a>
                        <a href="{{ route('admin.settlements.index') }}" class="btn btn-soft"><i class="bi bi-cash-stack me-1"></i> Settlements</a>
                        <a href="{{ route('admin.tickets.index') }}" class="btn btn-soft"><i class="bi bi-life-preserver me-1"></i> Support inbox</a>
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
            const ctx = document.getElementById('adminChart');
            if (!ctx || typeof Chart === 'undefined') return;

            const rows = @json($chart);

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: rows.map((row) => row.label),
                    datasets: [
                        {
                            label: 'Revenue (₹)',
                            data: rows.map((row) => row.revenue),
                            borderColor: '#14532d',
                            backgroundColor: 'rgba(20, 83, 45, .12)',
                            fill: true,
                            tension: .35,
                        },
                        {
                            label: 'Commission (₹)',
                            data: rows.map((row) => row.commission),
                            borderColor: '#f59e0b',
                            backgroundColor: 'rgba(245, 158, 11, .12)',
                            fill: true,
                            tension: .35,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, ticks: { callback: (value) => '₹' + value } } },
                },
            });
        })();
    </script>
@endpush
