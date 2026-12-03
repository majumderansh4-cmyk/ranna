@extends('layouts.app')

@section('title', 'Checkout')
@section('heading', 'Checkout')
@section('subtitle', 'Confirm your delivery address and payment method.')

@section('content')
    <form method="POST" action="{{ route('customer.checkout.store') }}">
        @csrf

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card-rb mb-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="h5 mb-0">Delivery address</h2>
                            <a href="{{ route('customer.profile.edit') }}" class="small fw-bold">Manage addresses</a>
                        </div>

                        @forelse ($addresses as $address)
                            <label class="role-option mb-2 w-100">
                                <input type="radio" name="address_id" value="{{ $address->id }}" class="form-check-input mt-1" @checked(old('address_id', $address->is_default) == $address->id) required>
                                <span class="flex-grow-1">
                                    <span class="r-title d-block">
                                        {{ $address->label }}
                                        @if ($address->is_default)
                                            <span class="badge-soft success ms-1">Default</span>
                                        @endif
                                    </span>
                                    <span class="r-desc d-block">{{ $address->recipient_name }} · {{ $address->phone }}</span>
                                    <span class="r-desc d-block">{{ $address->fullAddress() }}</span>
                                </span>
                            </label>
                        @empty
                            <div class="alert alert-warning mb-0">
                                You need a delivery address first.
                                <a href="{{ route('customer.profile.edit') }}" class="fw-bold">Add an address</a>.
                            </div>
                        @endforelse

                        @error('address_id')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="card-rb mb-4">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Payment method</h2>

                        <label class="role-option mb-2 w-100">
                            <input type="radio" name="payment_method" value="cash" class="form-check-input mt-1" @checked(old('payment_method', 'cash') === 'cash')>
                            <span>
                                <span class="r-title d-block"><i class="bi bi-cash-coin me-1"></i>Cash on delivery</span>
                                <span class="r-desc">Pay the delivery partner when your food arrives.</span>
                            </span>
                        </label>

                        <label class="role-option w-100">
                            <input type="radio" name="payment_method" value="upi" class="form-check-input mt-1" @checked(old('payment_method') === 'upi')>
                            <span>
                                <span class="r-title d-block"><i class="bi bi-phone me-1"></i>UPI</span>
                                <span class="r-desc">Pay to <strong>{{ $upiId ?? 'rannabari@upi' }}</strong>, then submit your transaction reference. Our team verifies it manually.</span>
                            </span>
                        </label>

                        @error('payment_method')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="card-rb">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Notes for the cook</h2>
                        <textarea name="notes" rows="3" class="form-control @error('notes') is-invalid @enderror" placeholder="Less spicy, no onion, ring the bell twice…" maxlength="500">{{ old('notes') }}</textarea>
                        @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card-rb sticky-summary">
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <span class="dish-emoji">{{ $provider?->isRestaurant() ? '🍛' : '🍲' }}</span>
                            <div class="min-w-0">
                                <div class="fw-bold text-truncate">{{ $provider?->providerName() }}</div>
                                <div class="small text-muted-2">{{ $items->count() }} dish{{ $items->count() === 1 ? '' : 'es' }}</div>
                            </div>
                        </div>

                        @foreach ($items as $row)
                            <div class="d-flex justify-content-between small py-1">
                                <span class="text-muted-2">{{ $row['quantity'] }} × {{ $row['item']->name }}</span>
                                <span>₹{{ number_format($row['line_total']) }}</span>
                            </div>
                        @endforeach

                        <hr class="hr-soft">

                        <div class="d-flex justify-content-between py-1"><span class="text-muted-2">Subtotal</span><span>₹{{ number_format($subtotal) }}</span></div>
                        <div class="d-flex justify-content-between py-1"><span class="text-muted-2">Delivery</span><span>{{ $deliveryFee > 0 ? '₹'.number_format($deliveryFee) : 'Free' }}</span></div>
                        <div class="d-flex justify-content-between py-1"><span class="text-muted-2">Platform fee</span><span>₹{{ number_format($platformFee) }}</span></div>
                        <div class="d-flex justify-content-between py-3 fw-bold fs-5"><span>Total</span><span>₹{{ number_format($total) }}</span></div>

                        <button type="submit" class="btn btn-rb w-100" @disabled($addresses->isEmpty())>
                            Place order <i class="bi bi-check2 ms-1"></i>
                        </button>

                        <div class="small text-muted-2 mt-3">
                            Your totals are verified and recalculated on the server. You will not be charged more than the amount shown here.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
