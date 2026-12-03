@extends('layouts.app')

@section('title', 'My orders')
@section('heading', 'My orders')
@section('subtitle', 'Every tiffin, past and present.')

@section('content')
    @forelse ($orders as $order)
        <a href="{{ route('customer.orders.show', $order) }}" class="card-rb d-block mb-3 text-reset">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <span class="dish-emoji">{{ $order->provider->isRestaurant() ? '🍛' : '🍲' }}</span>
                        <div>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="fw-bold">{{ $order->provider->providerName() }}</span>
                                <x-status-badge :status="$order->status" />
                            </div>
                            <div class="small text-muted-2">
                                {{ $order->order_number }} · {{ $order->meal_period->label() }} · {{ $order->scheduled_date->format('D, d M Y') }}
                            </div>
                            <div class="small text-muted-2">
                                {{ $order->items->sum('quantity') }} item(s) · {{ $order->payment_method->label() }}
                            </div>
                        </div>
                    </div>
                    <div class="text-end">
                        <div class="fs-5 fw-bold">₹{{ number_format($order->total) }}</div>
                        <div class="small text-muted-2">{{ $order->placed_at?->diffForHumans() ?? $order->created_at->diffForHumans() }}</div>
                        <span class="small fw-bold" style="color: var(--rb-green)">View details <i class="bi bi-arrow-right"></i></span>
                    </div>
                </div>
            </div>
        </a>
    @empty
        <div class="card-rb">
            <x-empty icon="🧾" title="No orders yet" text="Your first home-cooked meal is a few taps away." :action-route="route('browse')" action-label="Browse kitchens" />
        </div>
    @endforelse

    <div class="mt-3">{{ $orders->links() }}</div>
@endsection
