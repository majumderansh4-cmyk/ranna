@extends('layouts.app')

@section('title', 'Your cart')
@section('heading', 'Your tiffin')
@section('subtitle', $provider ? 'Cooking from '.$provider->providerName() : 'Add dishes from a kitchen to begin.')

@section('content')
    @if ($items->isEmpty())
        <div class="card-rb">
            <x-empty icon="🧺" title="Your cart is empty" text="Browse kitchens near you and add a home-cooked dish." :action-route="route('browse')" action-label="Browse kitchens" />
        </div>
    @else
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card-rb mb-3">
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <span class="dish-emoji">{{ $provider?->isRestaurant() ? '🍛' : '🍲' }}</span>
                            <div>
                                <div class="fw-bold">{{ $provider?->providerName() }}</div>
                                <a href="{{ route('providers.show', $provider) }}" class="small">View kitchen <i class="bi bi-arrow-right"></i></a>
                            </div>
                        </div>

                        @foreach ($items as $row)
                            <div class="d-flex gap-3 py-3 soft-divider">
                                <div class="flex-grow-1 min-w-0">
                                    <div class="fw-bold">{{ $row['item']->name }}</div>
                                    <div class="small text-muted-2">₹{{ number_format($row['item']->price) }} each</div>
                                    @if ($row['item']->description)
                                        <p class="small text-muted-2 mb-0 mt-1">{{ \Illuminate\Support\Str::limit($row['item']->description, 90) }}</p>
                                    @endif
                                </div>
                                <div class="text-end flex-shrink-0">
                                    <div class="price mb-2">₹{{ number_format($row['line_total']) }}</div>
                                    <form method="POST" action="{{ route('customer.cart.update', $row['item']) }}" class="d-flex align-items-center gap-1 justify-content-end">
                                        @csrf
                                        @method('PATCH')
                                        <input type="number" name="quantity" value="{{ $row['quantity'] }}" min="0" max="50" class="form-control form-control-sm qty-input" aria-label="Quantity">
                                        <button type="submit" class="btn btn-icon" title="Update quantity"><i class="bi bi-arrow-repeat"></i></button>
                                    </form>
                                    <form method="POST" action="{{ route('customer.cart.remove', $row['item']) }}" class="mt-1" data-confirm="Remove this dish from your cart?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-link btn-sm text-danger p-0">Remove</button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <a href="{{ route('browse') }}" class="btn btn-soft"><i class="bi bi-arrow-left me-1"></i> Keep browsing</a>
            </div>

            <div class="col-lg-4">
                <div class="card-rb sticky-summary">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Bill summary</h2>

                        @if ($freeAbove > 0)
                            <div class="small text-muted-2 mb-1">
                                @if ($subtotal >= $freeAbove)
                                    <span class="text-success fw-bold"><i class="bi bi-check-circle me-1"></i>You unlocked free delivery</span>
                                @else
                                    Add ₹{{ number_format($freeAbove - $subtotal) }} more for free delivery
                                @endif
                            </div>
                            <div class="progress mb-3" style="height:6px">
                                <div class="progress-bar" style="width: {{ min(100, ($subtotal / max(1, $freeAbove)) * 100) }}%; background: var(--rb-green)"></div>
                            </div>
                        @endif

                        <div class="d-flex justify-content-between py-2 soft-divider"><span class="text-muted-2">Subtotal</span><span>₹{{ number_format($subtotal) }}</span></div>
                        <div class="d-flex justify-content-between py-2 soft-divider"><span class="text-muted-2">Delivery</span><span>{{ $deliveryFee > 0 ? '₹'.number_format($deliveryFee) : 'Free' }}</span></div>
                        <div class="d-flex justify-content-between py-2 soft-divider"><span class="text-muted-2">Platform fee</span><span>₹{{ number_format($platformFee) }}</span></div>
                        <div class="d-flex justify-content-between py-3 fw-bold fs-5"><span>Total</span><span>₹{{ number_format($total) }}</span></div>

                        <a href="{{ route('customer.checkout') }}" class="btn btn-rb w-100">
                            Continue to checkout <i class="bi bi-arrow-right ms-1"></i>
                        </a>

                        <div class="small text-muted-2 mt-3">
                            <i class="bi bi-shield-check me-1"></i> Prices are recalculated on the server at checkout.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection
