@extends('layouts.app')

@section('title', 'Payments')
@section('heading', 'Payments')
@section('subtitle', 'Verify manual UPI transfers and handle refunds.')

@section('content')
    <div class="d-flex flex-wrap gap-2 mb-4">
        <a href="{{ route('admin.payments.index') }}" class="chip {{ ! request('status') ? 'active' : '' }}">All payments</a>
        @foreach (\App\Support\Enums\PaymentStatus::cases() as $statusOption)
            <a href="{{ route('admin.payments.index', ['status' => $statusOption->value]) }}" class="chip {{ request('status') === $statusOption->value ? 'active' : '' }}">{{ $statusOption->label() }}</a>
        @endforeach
        <a href="{{ route('admin.payments.index', ['method' => 'upi']) }}" class="chip {{ request('method') === 'upi' ? 'active' : '' }}">UPI only</a>
    </div>

    <div class="card-rb">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0">Payment records</h2>
                <span class="badge-soft">{{ $payments->total() }}</span>
            </div>

            @forelse ($payments as $payment)
                <div class="py-3 soft-divider">
                    <div class="d-flex flex-wrap justify-content-between gap-2">
                        <div class="min-w-0">
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="fw-bold">₹{{ number_format($payment->amount) }}</span>
                                <x-status-badge :status="$payment->status" />
                                <span class="badge-soft">{{ $payment->method->label() }}</span>
                            </div>
                            <div class="small text-muted-2">
                                {{ $payment->customer?->name }}
                                @if ($payment->order)
                                    · Order {{ $payment->order->order_number }}
                                @endif
                                @if ($payment->subscription)
                                    · Subscription {{ $payment->subscription->subscription_number }}
                                @endif
                            </div>
                            <div class="small text-muted-2">
                                Created {{ $payment->created_at->format('d M Y, h:i A') }}
                                @if ($payment->paid_at)
                                    · Paid {{ $payment->paid_at->format('d M Y') }}
                                @endif
                            </div>
                            @if ($payment->upi_transaction_id)
                                <div class="small"><i class="bi bi-hash me-1"></i>UPI ref: <span class="fw-semibold">{{ $payment->upi_transaction_id }}</span></div>
                            @endif
                            @if ($payment->reference)
                                <div class="small text-muted-2">Reference: {{ $payment->reference }}</div>
                            @endif
                            @if ($payment->verifier)
                                <div class="small text-muted-2">Verified by {{ $payment->verifier->name }}</div>
                            @endif
                        </div>

                        <div class="text-end">
                            @if ($payment->status === \App\Support\Enums\PaymentStatus::Pending)
                                <form method="POST" action="{{ route('admin.payments.verify', $payment) }}" class="d-flex gap-2 justify-content-end">
                                    @csrf
                                    <input type="text" name="reference" class="form-control form-control-sm" style="max-width: 170px" placeholder="Bank / UPI reference">
                                    <button type="submit" class="btn btn-rb btn-sm">Mark paid</button>
                                </form>
                            @endif

                            @if ($payment->status === \App\Support\Enums\PaymentStatus::Paid)
                                <button type="button" class="btn btn-soft btn-sm" data-bs-toggle="collapse" data-bs-target="#refund-{{ $payment->id }}">Refund</button>
                                <div class="collapse mt-2" id="refund-{{ $payment->id }}">
                                    <form method="POST" action="{{ route('admin.payments.refund', $payment) }}" class="row g-2" data-confirm="Issue this refund?">
                                        @csrf
                                        <div class="col-5">
                                            <input type="number" name="amount" min="1" max="{{ $payment->amount }}" step="0.01" class="form-control form-control-sm" placeholder="Amount" required>
                                        </div>
                                        <div class="col-7">
                                            <input type="text" name="reason" class="form-control form-control-sm" maxlength="255" placeholder="Reason" required>
                                        </div>
                                        <div class="col-12 text-end">
                                            <button type="submit" class="btn btn-soft btn-sm text-danger">Record refund</button>
                                        </div>
                                    </form>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <x-empty icon="💳" title="No payments" text="Payments appear here as soon as customers check out." />
            @endforelse

            <div class="mt-3">{{ $payments->links() }}</div>
        </div>
    </div>
@endsection
