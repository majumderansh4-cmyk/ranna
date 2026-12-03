@extends('layouts.app')

@section('title', 'Orders')
@section('heading', 'Orders')
@section('subtitle', 'Every order on the platform, with delivery assignment.')

@section('content')
    <div class="card-rb mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.orders.index') }}" class="row g-2 align-items-end">
                <div class="col-sm-5">
                    <label for="q" class="form-label">Order number</label>
                    <input type="text" name="q" id="q" value="{{ request('q') }}" class="form-control" placeholder="RB-…">
                </div>
                <div class="col-sm-5">
                    <label for="status" class="form-label">Status</label>
                    <select name="status" id="status" class="form-select">
                        <option value="">All statuses</option>
                        @foreach (\App\Support\Enums\OrderStatus::cases() as $statusOption)
                            <option value="{{ $statusOption->value }}" @selected(request('status') === $statusOption->value)>{{ $statusOption->label() }}</option>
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
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0">Order list</h2>
                <span class="badge-soft">{{ $orders->total() }}</span>
            </div>

            <div class="table-responsive">
                <table class="table-rb">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Kitchen</th>
                            <th>Status</th>
                            <th>Delivery</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($orders as $order)
                            @php
                                $assignment = $order->deliveryAssignment;
                                $canAssign = ! in_array($order->status, [
                                    \App\Support\Enums\OrderStatus::Pending,
                                    \App\Support\Enums\OrderStatus::Rejected,
                                    \App\Support\Enums\OrderStatus::Cancelled,
                                    \App\Support\Enums\OrderStatus::Refunded,
                                    \App\Support\Enums\OrderStatus::Delivered,
                                ], true);
                            @endphp
                            <tr>
                                <td>
                                    <div class="small fw-bold">{{ $order->order_number }}</div>
                                    <div class="small text-muted-2">{{ $order->placed_at?->format('d M, h:i A') }}</div>
                                </td>
                                <td>
                                    <div class="small">{{ $order->customer?->name }}</div>
                                    <div class="small text-muted-2">{{ $order->customer?->phone }}</div>
                                </td>
                                <td class="small">{{ $order->provider?->providerName() }}</td>
                                <td>
                                    <x-status-badge :status="$order->status" />
                                    <div class="mt-1"><x-status-badge :status="$order->payment_status" /></div>
                                </td>
                                <td>
                                    @if ($assignment?->deliveryPartner)
                                        <div class="small fw-semibold">{{ $assignment->deliveryPartner->name }}</div>
                                        <div class="small text-muted-2">{{ $assignment->status->label() }}</div>
                                    @elseif ($canAssign)
                                        <form method="POST" action="{{ route('admin.orders.assign', $order) }}" class="d-flex gap-1">
                                            @csrf
                                            <select name="delivery_partner_id" class="form-select form-select-sm" style="min-width: 130px" required>
                                                <option value="">Assign…</option>
                                                @foreach ($partners as $partner)
                                                    <option value="{{ $partner->id }}">{{ $partner->name }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="btn btn-soft btn-sm">Go</button>
                                        </form>
                                    @else
                                        <span class="small text-muted-2">Not ready</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="fw-bold">₹{{ number_format($order->total) }}</div>
                                    <div class="small text-muted-2">{{ $order->payment_method->label() }}</div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted-2 small py-4">No orders match this filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $orders->links() }}</div>
        </div>
    </div>
@endsection
