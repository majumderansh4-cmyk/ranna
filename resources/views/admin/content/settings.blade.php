@extends('layouts.app')

@section('title', 'Platform settings')
@section('heading', 'Platform settings')
@section('subtitle', 'Fees, radius, request windows, payouts and support details.')

@section('content')
    <form method="POST" action="{{ route('admin.settings.update') }}">
        @csrf
        @method('PUT')

        <div class="row g-4">
            <div class="col-xl-8">
                <div class="card-rb mb-4">
                    <div class="card-body">
                        <h2 class="h5 mb-1">Fees &amp; delivery</h2>
                        <p class="small text-muted-2 mb-3">These values are applied at checkout and shown to customers.</p>

                        <div class="row g-3">
                            @foreach (['delivery_fee', 'free_delivery_above', 'platform_fee_percent', 'min_order_value'] as $key)
                                <div class="col-sm-6">
                                    <label for="setting-{{ $key }}" class="form-label">{{ $keys[$key] }}</label>
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        name="settings[{{ $key }}]"
                                        id="setting-{{ $key }}"
                                        value="{{ old('settings.'.$key, $values[$key]) }}"
                                        class="form-control"
                                    >
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="card-rb mb-4">
                    <div class="card-body">
                        <h2 class="h5 mb-1">Operations</h2>
                        <p class="small text-muted-2 mb-3">Discovery radius, commissions and special request rules.</p>

                        <div class="row g-3">
                            @foreach (['default_service_radius_km', 'default_commission_rate', 'request_advance_hours', 'replacement_compensation_per_meal'] as $key)
                                <div class="col-sm-6">
                                    <label for="setting-{{ $key }}" class="form-label">{{ $keys[$key] }}</label>
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        name="settings[{{ $key }}]"
                                        id="setting-{{ $key }}"
                                        value="{{ old('settings.'.$key, $values[$key]) }}"
                                        class="form-control"
                                    >
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="card-rb mb-4">
                    <div class="card-body">
                        <h2 class="h5 mb-1">Payments &amp; support</h2>
                        <p class="small text-muted-2 mb-3">Shown at checkout and on the contact page.</p>

                        <div class="row g-3">
                            @foreach (['upi_id', 'upi_name', 'support_phone', 'support_email'] as $key)
                                <div class="col-sm-6">
                                    <label for="setting-{{ $key }}" class="form-label">{{ $keys[$key] }}</label>
                                    <input
                                        type="{{ $key === 'support_email' ? 'email' : 'text' }}"
                                        name="settings[{{ $key }}]"
                                        id="setting-{{ $key }}"
                                        value="{{ old('settings.'.$key, $values[$key]) }}"
                                        class="form-control"
                                    >
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-rb">Save settings</button>
            </div>

            <div class="col-xl-4">
                <div class="card-rb sticky-summary">
                    <div class="card-body small text-muted-2">
                        <div class="fw-bold text-dark mb-2">How settings are used</div>
                        <ul class="ps-3 d-flex flex-column gap-2 mb-0">
                            <li><strong>Delivery fee</strong> is added unless the order crosses the free-delivery threshold.</li>
                            <li><strong>Platform fee</strong> is a percentage of the food subtotal and is recorded in the ledger.</li>
                            <li><strong>Request advance</strong> is the minimum notice for a special dish request.</li>
                            <li><strong>Commission</strong> is the default rate for new kitchens; existing profiles keep their own rate.</li>
                            <li><strong>UPI details</strong> appear on the customer checkout and order pages for manual payment.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
