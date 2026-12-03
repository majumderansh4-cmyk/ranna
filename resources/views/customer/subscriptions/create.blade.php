@extends('layouts.app')

@section('title', 'New subscription')
@section('heading', 'Start a tiffin plan')
@section('subtitle', 'Pick a kitchen, a plan and a start date.')

@section('content')
    <form method="POST" action="{{ route('customer.subscriptions.store') }}">
        @csrf
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card-rb mb-4">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Choose a plan</h2>
                        @forelse ($plans as $plan)
                            <label class="role-option mb-2 w-100">
                                <input type="radio" name="subscription_plan_id" value="{{ $plan->id }}" class="form-check-input mt-1" @checked((int) old('subscription_plan_id') === $plan->id || ($loop->first && ! old('subscription_plan_id'))) required>
                                <span class="flex-grow-1">
                                    <span class="d-flex justify-content-between gap-2">
                                        <span class="r-title">{{ $plan->name }}</span>
                                        <span class="fw-bold">₹{{ number_format($plan->price) }} / meal</span>
                                    </span>
                                    <span class="r-desc d-block">
                                        {{ $plan->meal_period->label() }} · {{ $plan->duration_days }} days · {{ $plan->meals_per_week }} meals/week
                                    </span>
                                    @if ($plan->description)
                                        <span class="r-desc d-block">{{ $plan->description }}</span>
                                    @endif
                                </span>
                            </label>
                        @empty
                            <div class="alert alert-warning mb-0">No subscription plans are available right now.</div>
                        @endforelse
                        @error('subscription_plan_id')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="card-rb mb-4">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Kitchen and schedule</h2>
                        <div class="mb-3">
                            <label for="provider_id" class="form-label">Kitchen</label>
                            <select name="provider_id" id="provider_id" class="form-select @error('provider_id') is-invalid @enderror" required>
                                <option value="">Choose a kitchen</option>
                                @foreach ($providers as $provider)
                                    <option value="{{ $provider->id }}" @selected((int) old('provider_id', $preselected) === (int) $provider->id)>
                                        {{ $provider->providerName() }} — {{ $provider->isRestaurant() ? 'Restaurant' : 'Home cook' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('provider_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label for="start_date" class="form-label">Start date</label>
                                <input type="date" name="start_date" id="start_date" value="{{ old('start_date', today()->toDateString()) }}" min="{{ today()->toDateString() }}" class="form-control" required>
                            </div>
                            <div class="col-sm-6">
                                <label for="delivery_address_id" class="form-label">Delivery address</label>
                                <select name="delivery_address_id" id="delivery_address_id" class="form-select">
                                    @foreach ($addresses as $address)
                                        <option value="{{ $address->id }}" @selected($address->is_default)>{{ $address->label }} — {{ $address->area }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="mt-3">
                            <label class="form-label d-block">Payment method</label>
                            <div class="d-flex gap-3">
                                <label class="role-option flex-grow-1">
                                    <input type="radio" name="payment_method" value="cash" class="form-check-input mt-1" checked>
                                    <span><span class="r-title d-block">Cash</span><span class="r-desc">Settle with the delivery partner</span></span>
                                </label>
                                <label class="role-option flex-grow-1">
                                    <input type="radio" name="payment_method" value="upi" class="form-check-input mt-1">
                                    <span><span class="r-title d-block">UPI</span><span class="r-desc">Manual verification</span></span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-rb">Start subscription</button>
                    <a href="{{ route('customer.subscriptions.index') }}" class="btn btn-soft">Cancel</a>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card-rb sticky-summary">
                    <div class="card-body">
                        <h2 class="h6 text-uppercase text-muted-2 mb-3">Good to know</h2>
                        <ul class="small text-muted-2 ps-3 d-flex flex-column gap-2 mb-0">
                            <li>Your meal calendar is generated when the subscription starts.</li>
                            <li>Pause the plan for holidays; future meals are held.</li>
                            <li>You can skip individual meals from the subscription page.</li>
                            <li>If your cook takes leave, an admin arranges a verified proxy cook.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
