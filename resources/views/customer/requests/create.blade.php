@extends('layouts.app')

@section('title', 'New special request')
@section('heading', 'Request a special dish')
@section('subtitle', 'Special requests need at least '.\App\Models\Setting::get('request_advance_hours', 12).' hours notice.')

@section('content')
    <form method="POST" action="{{ route('customer.requests.store') }}">
        @csrf
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card-rb mb-4">
                    <div class="card-body">
                        <h2 class="h5 mb-3">What would you like?</h2>

                        <div class="mb-3">
                            <label for="dish_name" class="form-label">Dish name</label>
                            <input type="text" name="dish_name" id="dish_name" value="{{ old('dish_name') }}" class="form-control @error('dish_name') is-invalid @enderror" placeholder="e.g. Mochar Ghonto, Kosha Mangsho" required>
                            @error('dish_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Details (optional)</label>
                            <textarea name="description" id="description" rows="3" class="form-control @error('description') is-invalid @enderror" maxlength="1000" placeholder="Portion size, spice level, ingredients to avoid…">{{ old('description') }}</textarea>
                            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="row g-3">
                            <div class="col-sm-4">
                                <label for="quantity" class="form-label">Portions</label>
                                <input type="number" name="quantity" id="quantity" value="{{ old('quantity', 1) }}" min="1" max="50" class="form-control" required>
                            </div>
                            <div class="col-sm-4">
                                <label for="meal_period" class="form-label">Meal</label>
                                <select name="meal_period" id="meal_period" class="form-select" required>
                                    @foreach ($mealPeriods as $period)
                                        <option value="{{ $period->value }}" @selected(old('meal_period', 'lunch') === $period->value)>{{ $period->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-4">
                                <label for="offered_price" class="form-label">Your budget (₹, optional)</label>
                                <input type="number" name="offered_price" id="offered_price" value="{{ old('offered_price') }}" min="0" step="1" class="form-control" placeholder="Per portion">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-rb mb-4">
                    <div class="card-body">
                        <h2 class="h5 mb-3">When and from whom?</h2>
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label for="requested_date" class="form-label">Date</label>
                                <input type="date" name="requested_date" id="requested_date" value="{{ old('requested_date', today()->addDay()->toDateString()) }}" min="{{ today()->toDateString() }}" class="form-control" required>
                            </div>
                            <div class="col-sm-6">
                                <label for="requested_time" class="form-label">Preferred time</label>
                                <input type="time" name="requested_time" id="requested_time" value="{{ old('requested_time', '13:00') }}" class="form-control">
                            </div>
                        </div>

                        <div class="mt-3">
                            <label for="provider_id" class="form-label">Preferred kitchen (optional)</label>
                            <select name="provider_id" id="provider_id" class="form-select">
                                <option value="">Let Ranna Bari find a cook</option>
                                @foreach ($providers as $provider)
                                    <option value="{{ $provider->id }}" @selected((int) old('provider_id', $preselected) === (int) $provider->id)>
                                        {{ $provider->providerName() }} — {{ $provider->isRestaurant() ? 'Restaurant' : 'Home cook' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mt-3">
                            <label for="customer_note" class="form-label">Note to the cook</label>
                            <textarea name="customer_note" id="customer_note" rows="2" class="form-control" maxlength="500" placeholder="Anything else they should know">{{ old('customer_note') }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-rb">Send request</button>
                    <a href="{{ route('customer.requests.index') }}" class="btn btn-soft">Cancel</a>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card-rb sticky-summary">
                    <div class="card-body">
                        <h2 class="h6 text-uppercase text-muted-2 mb-3">How it works</h2>
                        <ol class="ps-3 small text-muted-2 d-flex flex-column gap-2 mb-0">
                            <li>The cook reviews your request and accepts, proposes a price or declines.</li>
                            <li>You confirm the price and it becomes a normal order.</li>
                            <li>Delivery and payment follow the usual flow.</li>
                        </ol>
                        <hr class="hr-soft">
                        <div class="small text-muted-2">
                            <i class="bi bi-clock-history me-1"></i>
                            Requests must be placed at least <strong>{{ \App\Models\Setting::get('request_advance_hours', 12) }} hours</strong> in advance.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
