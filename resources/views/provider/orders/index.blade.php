@extends('layouts.app')

@section('title', 'Orders')
@section('heading', 'Orders')
@section('subtitle', 'Accept, cook and hand over — one order at a time.')

@section('content')
    <div class="d-flex flex-wrap gap-2 mb-4">
        @foreach (['active' => 'Active', 'completed' => 'Completed', 'cancelled' => 'Cancelled / rejected', 'all' => 'All'] as $value => $label)
            <a href="{{ route('provider.orders.index', array_filter(['status' => $value])) }}" class="chip {{ $status === $value ? 'active' : '' }}">{{ $label }}</a>
        @endforeach
    </div>

    @forelse ($orders as $order)
        <div class="card-rb mb-3">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between gap-3">
                    <div class="min-w-0">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="fw-bold">{{ $order->order_number }}</span>
                            <x-status-badge :status="$order->status" />
                            <x-status-badge :status="$order->payment_status" />
                        </div>
                        <div class="small text-muted-2">
                            {{ $order->customer?->name }} · {{ $order->meal_period->label() }} · {{ $order->scheduled_date?->format('D, d M Y') }}
                        </div>
                        <div class="small text-muted-2">
                            {{ $order->payment_method->label() }} · placed {{ $order->placed_at?->diffForHumans() ?? $order->created_at->diffForHumans() }}
                        </div>

                        @foreach ($order->items as $item)
                            <div class="small mt-1">{{ $item->quantity }} × {{ $item->item_name }}</div>
                        @endforeach

                        @if ($order->notes)
                            <div class="small mt-2 p-2 rounded-3" style="background: var(--rb-cream)">
                                <i class="bi bi-chat-left-text me-1"></i>{{ $order->notes }}
                            </div>
                        @endif

                        @if ($order->address)
                            <div class="small text-muted-2 mt-2">
                                <i class="bi bi-geo-alt me-1"></i>{{ $order->address->fullAddress() }}
                            </div>
                        @endif

                        @if ($order->deliveryAssignment?->deliveryPartner)
                            <div class="small text-muted-2">
                                <i class="bi bi-truck me-1"></i>{{ $order->deliveryAssignment->deliveryPartner->name }}
                                · {{ $order->deliveryAssignment->deliveryPartner->phone }}
                            </div>
                        @endif
                    </div>

                    <div class="text-end">
                        <div class="fs-5 fw-bold">₹{{ number_format($order->subtotal) }}</div>
                        <div class="small text-muted-2 mb-2">Your share before commission</div>

                        <div class="d-flex flex-wrap gap-2 justify-content-end">
                            @if ($order->status === \App\Support\Enums\OrderStatus::Pending)
                                <form method="POST" action="{{ route('provider.orders.transition', [$order, 'accept']) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-rb btn-sm">Accept</button>
                                </form>
                                <form method="POST" action="{{ route('provider.orders.transition', [$order, 'reject']) }}" data-confirm="Reject this order? The customer will be notified.">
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
                                    <button type="submit" class="btn btn-rb btn-sm">Mark ready for pickup</button>
                                </form>
                            @elseif ($order->status === \App\Support\Enums\OrderStatus::ReadyForPickup)
                                <span class="badge-soft info">Waiting for delivery partner</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="card-rb">
            <x-empty icon="🧾" title="No orders in this view" text="New orders will show up as soon as customers order from your published menu." :action-route="route('provider.menus.index')" action-label="Manage menus" />
        </div>
    @endforelse

    <div class="mt-3">{{ $orders->links() }}</div>
@endsection
