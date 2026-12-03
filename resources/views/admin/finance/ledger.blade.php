@extends('layouts.app')

@section('title', 'Ledger')
@section('heading', 'Financial ledger')
@section('subtitle', 'Append-only double-entry record of every rupee on the platform.')

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-sm-6">
            <div class="stat-card">
                <div class="label">Total credit</div>
                <div class="value">₹{{ number_format($totals['credit']) }}</div>
                <div class="hint">Money credited to kitchens, partners and platform</div>
            </div>
        </div>
        <div class="col-sm-6">
            <div class="stat-card">
                <div class="label">Total debit</div>
                <div class="value">₹{{ number_format($totals['debit']) }}</div>
                <div class="hint">Payouts, refunds and adjustments</div>
            </div>
        </div>
    </div>

    <div class="card-rb mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.ledger.index') }}" class="row g-2 align-items-end">
                <div class="col-sm-5">
                    <label for="account" class="form-label">Account</label>
                    <select name="account" id="account" class="form-select">
                        <option value="">All accounts</option>
                        @foreach (\App\Support\Enums\LedgerAccount::cases() as $accountOption)
                            <option value="{{ $accountOption->value }}" @selected(request('account') === $accountOption->value)>{{ $accountOption->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-5">
                    <label for="type" class="form-label">Entry type</label>
                    <select name="type" id="type" class="form-select">
                        <option value="">All types</option>
                        @foreach (\App\Support\Enums\LedgerType::cases() as $typeOption)
                            <option value="{{ $typeOption->value }}" @selected(request('type') === $typeOption->value)>{{ $typeOption->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-2">
                    <button type="submit" class="btn btn-rb w-100">Filter</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card-rb">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table-rb">
                    <thead>
                        <tr>
                            <th>Entry</th>
                            <th>Account / user</th>
                            <th>Type</th>
                            <th>Description</th>
                            <th class="text-end">Credit</th>
                            <th class="text-end">Debit</th>
                            <th class="text-end">Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($entries as $entry)
                            <tr>
                                <td>
                                    <div class="small fw-bold">{{ $entry->entry_number }}</div>
                                    @if ($entry->order)
                                        <div class="small text-muted-2">{{ $entry->order->order_number }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge-soft">{{ $entry->account->label() }}</span>
                                    @if ($entry->user)
                                        <div class="small text-muted-2">{{ $entry->user->name }}</div>
                                    @endif
                                </td>
                                <td class="small">{{ $entry->type->label() }}</td>
                                <td class="small">{{ $entry->description }}</td>
                                <td class="text-end fw-bold {{ $entry->credit > 0 ? 'text-success' : '' }}">{{ $entry->credit > 0 ? '₹'.number_format($entry->credit) : '—' }}</td>
                                <td class="text-end fw-bold {{ $entry->debit > 0 ? 'text-danger' : '' }}">{{ $entry->debit > 0 ? '₹'.number_format($entry->debit) : '—' }}</td>
                                <td class="text-end small text-muted-2">{{ $entry->created_at?->format('d M Y, H:i') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted-2 small py-4">No ledger entries match this filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $entries->links() }}</div>
            <p class="small text-muted-2 mt-3 mb-0">
                <i class="bi bi-lock me-1"></i>
                Entries are never edited or deleted. Refunds and corrections are posted as compensating entries so the trail stays auditable.
            </p>
        </div>
    </div>
@endsection
