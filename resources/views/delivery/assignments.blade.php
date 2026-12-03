@extends('layouts.app')

@section('title', 'My deliveries')
@section('heading', 'My deliveries')
@section('subtitle', 'Everything assigned to you, newest first.')

@section('content')
    @forelse ($assignments as $assignment)
        @php
            $order = $assignment->order;
            $provider = $order?->provider;
        @endphp
        <div class="card-rb mb-3">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between gap-3">
                    <div class="min-w-0">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="fw-bold">{{ $order?->order_number }}</span>
                            <x-status-badge :status="$assignment->status" />
                            @if ($order)
                                <x-status-badge :status="$order->status" />
                            @endif
                        </div>
                        <div class="small text-muted-2">
                            {{ $provider?->providerName() }} → {{ $order?->customer?->name }}
                        </div>
                        <div class="small text-muted-2">
                            <i class="bi bi-geo-alt me-1"></i>{{ $order?->address?->fullAddress() }}
                        </div>
                        <div class="small text-muted-2">
                            @if ($order)
                                {{ $order->meal_period->label() }} · {{ $order->scheduled_date?->format('D, d M') }} ·
                                {{ $order->payment_method->label() }}
                            @endif
                            @if ($assignment->distance_km)
                                · {{ number_format($assignment->distance_km, 1) }} km
                            @endif
                        </div>
                        @if ($order?->customer?->phone)
                            <a href="tel:{{ $order->customer->phone }}" class="small fw-bold"><i class="bi bi-telephone me-1"></i>{{ $order->customer->phone }}</a>
                        @endif
                    </div>

                    <div class="text-end">
                        <div class="fw-bold">₹{{ number_format($assignment->earning ?? 0) }}</div>
                        <div class="small text-muted-2 mb-2">Delivery earning</div>

                        <div class="d-flex flex-wrap gap-2 justify-content-end">
                            @if ($assignment->status === \App\Support\Enums\AssignmentStatus::Offered)
                                <form method="POST" action="{{ route('delivery.assignments.accept', $assignment) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-rb btn-sm">Accept</button>
                                </form>
                            @elseif ($assignment->status === \App\Support\Enums\AssignmentStatus::Accepted)
                                <form method="POST" action="{{ route('delivery.assignments.pickup', $assignment) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-rb btn-sm">Confirm pickup</button>
                                </form>
                            @endif

                            @if (in_array($assignment->status, [\App\Support\Enums\AssignmentStatus::Accepted, \App\Support\Enums\AssignmentStatus::PickedUp], true))
                                <form method="POST" action="{{ route('delivery.assignments.complete', $assignment) }}" data-confirm="Confirm this delivery is complete?">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-rb btn-sm">Mark delivered</button>
                                </form>
                            @endif

                            @if ($assignment->delivered_at)
                                <span class="small text-muted-2 align-self-center">{{ $assignment->delivered_at->format('d M, h:i A') }}</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="card-rb">
            <x-empty icon="🛵" title="No deliveries yet" text="When admin assigns you an order, it will appear here with pickup and drop details." />
        </div>
    @endforelse

    <div class="mt-3">{{ $assignments->links() }}</div>
@endsection
