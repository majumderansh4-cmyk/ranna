@extends('layouts.app')

@section('title', 'Delivery earnings')
@section('heading', 'Delivery earnings')
@section('subtitle', 'Delivery charges credited to you, straight from the ledger.')

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-sm-6">
            <div class="stat-card">
                <div class="label">This month</div>
                <div class="value">₹{{ number_format($monthEarnings) }}</div>
                <div class="hint">Credited for completed drops</div>
            </div>
        </div>
        <div class="col-sm-6">
            <div class="stat-card">
                <div class="label">All time</div>
                <div class="value">₹{{ number_format($totalEarnings) }}</div>
                <div class="hint">{{ $entries->total() }} ledger entries</div>
            </div>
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
                            <tr><td colspan="6" class="text-center text-muted-2 small py-4">No earnings yet. Complete your first delivery to see it here.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $entries->links() }}</div>
        </div>
    </div>

    <div class="card-rb mt-4">
        <div class="card-body small text-muted-2">
            <div class="fw-bold text-dark mb-1">About your earnings</div>
            Each completed delivery credits the delivery charge to your ledger. Payouts are settled by the Ranna Bari team, usually every week. The ledger is append-only, so corrections appear as separate entries rather than edits.
        </div>
    </div>
@endsection
