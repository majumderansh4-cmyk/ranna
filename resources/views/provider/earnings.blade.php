@extends('layouts.app')

@section('title', 'Earnings')
@section('heading', 'Earnings')
@section('subtitle', 'Every rupee that comes to your kitchen, recorded in the ledger.')

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="label">Today</div>
                <div class="value">₹{{ number_format($todayEarnings) }}</div>
                <div class="hint">Delivered and settled today</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="label">This month</div>
                <div class="value">₹{{ number_format($monthEarnings) }}</div>
                <div class="hint">Before adjustments</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="label">All time</div>
                <div class="value">₹{{ number_format($totalEarnings) }}</div>
                <div class="hint">{{ $deliveredOrders }} delivered order(s)</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="label">Last settlement</div>
                <div class="value" style="font-size:1.15rem">
                    @if ($settlements->first())
                        ₹{{ number_format($settlements->first()->net_amount) }}
                    @else
                        —
                    @endif
                </div>
                <div class="hint">
                    @if ($settlements->first())
                        {{ $settlements->first()->status->label() }} · {{ $settlements->first()->period_end->format('d M') }}
                    @else
                        Weekly payouts
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card-rb mb-4">
                <div class="card-body">
                    <h2 class="h5 mb-3">Last 14 days</h2>
                    <canvas id="earningsChart" height="170"></canvas>
                </div>
            </div>

            <div class="card-rb">
                <div class="card-body">
                    <h2 class="h5 mb-3">Ledger entries</h2>
                    <div class="table-responsive">
                        <table class="table-rb">
                            <thead>
                                <tr>
                                    <th>Entry</th>
                                    <th>Description</th>
                                    <th>Type</th>
                                    <th class="text-end">Credit</th>
                                    <th class="text-end">Debit</th>
                                    <th class="text-end">Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($entries as $entry)
                                    <tr>
                                        <td><span class="small fw-bold">{{ $entry->entry_number }}</span></td>
                                        <td class="small">{{ $entry->description }}</td>
                                        <td><span class="badge-soft">{{ $entry->type->label() }}</span></td>
                                        <td class="text-end fw-bold {{ $entry->credit > 0 ? 'text-success' : '' }}">{{ $entry->credit > 0 ? '₹'.number_format($entry->credit) : '—' }}</td>
                                        <td class="text-end fw-bold {{ $entry->debit > 0 ? 'text-danger' : '' }}">{{ $entry->debit > 0 ? '₹'.number_format($entry->debit) : '—' }}</td>
                                        <td class="text-end small text-muted-2">{{ $entry->created_at?->format('d M Y') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center text-muted-2 small py-4">No ledger entries yet. Your first delivered order will appear here.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">{{ $entries->links() }}</div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card-rb mb-4">
                <div class="card-body">
                    <h2 class="h5 mb-3">Recent settlements</h2>
                    @forelse ($settlements as $settlement)
                        <div class="d-flex justify-content-between align-items-start py-2 soft-divider">
                            <div>
                                <div class="fw-semibold small">₹{{ number_format($settlement->net_amount) }}</div>
                                <div class="small text-muted-2">{{ $settlement->period_start->format('d M') }} – {{ $settlement->period_end->format('d M') }}</div>
                            </div>
                            <x-status-badge :status="$settlement->status" />
                        </div>
                    @empty
                        <p class="small text-muted-2 mb-0">Settlements are created weekly by the admin team.</p>
                    @endforelse
                </div>
            </div>

            <div class="card-rb">
                <div class="card-body small text-muted-2">
                    <div class="fw-bold text-dark mb-1">How earnings work</div>
                    On every delivered order, your food subtotal is credited to your kitchen ledger and the platform commission is recorded separately. Payouts are settled every week by bank transfer or UPI. The ledger is append-only: corrections are made with compensating entries, never edits.
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <script>
        (function () {
            const ctx = document.getElementById('earningsChart');
            if (!ctx || typeof Chart === 'undefined') return;

            const rows = @json($chart);

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: rows.map((row) => row.label),
                    datasets: [{
                        label: 'Earnings (₹)',
                        data: rows.map((row) => row.amount),
                        borderColor: '#14532d',
                        backgroundColor: 'rgba(20, 83, 45, .12)',
                        fill: true,
                        tension: .35,
                        pointRadius: 3,
                    }],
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
