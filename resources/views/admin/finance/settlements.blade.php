@extends('layouts.app')

@section('title', 'Settlements')
@section('heading', 'Settlements')
@section('subtitle', 'Weekly payouts to kitchens and delivery partners.')

@section('content')
    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card-rb">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 mb-0">Settlement records</h2>
                        <span class="badge-soft">{{ $settlements->total() }}</span>
                    </div>

                    @forelse ($settlements as $settlement)
                        <div class="py-3 soft-divider">
                            <div class="d-flex flex-wrap justify-content-between gap-2">
                                <div>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <span class="fw-bold">{{ $settlement->user?->name }}</span>
                                        <x-status-badge :status="$settlement->status" />
                                    </div>
                                    <div class="small text-muted-2">
                                        {{ $settlement->period_start->format('d M') }} – {{ $settlement->period_end->format('d M Y') }}
                                        · {{ $settlement->user?->role->label() }}
                                    </div>
                                    <div class="small text-muted-2">
                                        Gross ₹{{ number_format($settlement->gross_amount) }}
                                        · Commission ₹{{ number_format($settlement->commission_amount) }}
                                    </div>
                                    @if ($settlement->paid_at)
                                        <div class="small text-muted-2">
                                            Paid {{ $settlement->paid_at->format('d M Y') }}
                                            @if ($settlement->reference)
                                                · Ref {{ $settlement->reference }}
                                            @endif
                                        </div>
                                    @endif
                                </div>

                                <div class="text-end">
                                    <div class="fs-5 fw-bold">₹{{ number_format($settlement->net_amount) }}</div>
                                    @if ($settlement->status === \App\Support\Enums\SettlementStatus::Pending)
                                        <form method="POST" action="{{ route('admin.settlements.pay', $settlement) }}" class="d-flex gap-1 mt-1" data-confirm="Mark this settlement as paid?">
                                            @csrf
                                            <input type="text" name="reference" class="form-control form-control-sm" style="max-width: 140px" placeholder="Txn / UTR">
                                            <button type="submit" class="btn btn-rb btn-sm">Pay</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <x-empty icon="💸" title="No settlements yet" text="Create a settlement when it is time to pay a kitchen or delivery partner." />
                    @endforelse

                    <div class="mt-3">{{ $settlements->links() }}</div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card-rb sticky-summary">
                <div class="card-body">
                    <h2 class="h5 mb-3">Create a settlement</h2>
                    <p class="small text-muted-2">
                        The amount is calculated from delivered orders in the period. For kitchens, commission is deducted at their profile rate; delivery partners are paid their delivery earnings.
                    </p>

                    <form method="POST" action="{{ route('admin.settlements.store') }}">
                        @csrf
                        <div class="mb-3">
                            <label for="user_id" class="form-label">Pay to</label>
                            <select name="user_id" id="user_id" class="form-select @error('user_id') is-invalid @enderror" required>
                                <option value="">Choose a partner…</option>
                                @foreach ($users as $partner)
                                    <option value="{{ $partner->id }}" @selected(old('user_id') == $partner->id)>{{ $partner->providerName() }} — {{ $partner->role->label() }}</option>
                                @endforeach
                            </select>
                            @error('user_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="row g-3">
                            <div class="col-6">
                                <label for="period_start" class="form-label">From</label>
                                <input type="date" name="period_start" id="period_start" value="{{ old('period_start', now()->startOfWeek()->toDateString()) }}" class="form-control" required>
                            </div>
                            <div class="col-6">
                                <label for="period_end" class="form-label">To</label>
                                <input type="date" name="period_end" id="period_end" value="{{ old('period_end', now()->endOfWeek()->toDateString()) }}" class="form-control" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-rb w-100 mt-3">Calculate &amp; create settlement</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
