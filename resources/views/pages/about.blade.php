@extends('layouts.public')

@section('title', 'Our story — Ranna Bari')

@section('content')
    <div class="container py-4 py-lg-5">
        <div class="hero mb-5">
            <div class="row g-4 align-items-center">
                <div class="col-lg-8">
                    <span class="eyebrow" style="color: var(--rb-saffron)">Our story</span>
                    <h1 class="mt-2 mb-3">Food that tastes like someone's home.</h1>
                    <p class="lead mb-0">
                        Ranna Bari began with a simple observation: the most memorable Bengali meals
                        in Kolkata are not always in restaurants. They are in the kitchens of aunties,
                        home cooks and small neighbourhood eateries that cook for the love of it.
                    </p>
                </div>
                <div class="col-lg-4 text-center">
                    <div class="display-1">🍲</div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-5">
            <div class="col-lg-8">
                <h2 class="section-title mb-3">Why we exist</h2>
                <p class="text-muted-2">
                    Home cooks are the backbone of Bengali food culture, yet they rarely have a fair
                    way to reach customers beyond word of mouth. At the same time, families want food
                    that is fresh, affordable and cooked with care — not a cold delivery from a chain.
                </p>
                <p class="text-muted-2">
                    Ranna Bari is the bridge. We give home kitchens a storefront, a delivery network
                    and a transparent payment system. Customers get honest food, clear pricing and the
                    comfort of knowing who cooked their meal.
                </p>

                <h2 class="section-title mt-4 mb-3">What we stand for</h2>
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="card-rb h-100"><div class="card-body">
                            <div class="stat-icon mb-3"><i class="bi bi-patch-check"></i></div>
                            <div class="fw-bold mb-1">Verified kitchens</div>
                            <p class="small text-muted-2 mb-0">Every cook and restaurant is reviewed by our team before going live.</p>
                        </div></div>
                    </div>
                    <div class="col-md-6">
                        <div class="card-rb h-100"><div class="card-body">
                            <div class="stat-icon saffron mb-3"><i class="bi bi-geo-alt"></i></div>
                            <div class="fw-bold mb-1">Neighbourhood first</div>
                            <p class="small text-muted-2 mb-0">We prioritise local kitchens within a sensible delivery radius.</p>
                        </div></div>
                    </div>
                    <div class="col-md-6">
                        <div class="card-rb h-100"><div class="card-body">
                            <div class="stat-icon terracotta mb-3"><i class="bi bi-journal-check"></i></div>
                            <div class="fw-bold mb-1">Transparent money</div>
                            <p class="small text-muted-2 mb-0">Commissions, delivery fees and settlements are recorded in an immutable ledger.</p>
                        </div></div>
                    </div>
                    <div class="col-md-6">
                        <div class="card-rb h-100"><div class="card-body">
                            <div class="stat-icon blue mb-3"><i class="bi bi-people"></i></div>
                            <div class="fw-bold mb-1">Fair to cooks</div>
                            <p class="small text-muted-2 mb-0">Home cooks keep the majority of every order, with weekly settlements.</p>
                        </div></div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card-rb sticky-summary">
                    <div class="card-body">
                        <h3 class="h5 mb-3">By the numbers</h3>
                        <div class="d-flex justify-content-between py-2 soft-divider"><span class="text-muted-2">Home kitchens</span><strong>120+</strong></div>
                        <div class="d-flex justify-content-between py-2 soft-divider"><span class="text-muted-2">Meals delivered</span><strong>18,000+</strong></div>
                        <div class="d-flex justify-content-between py-2 soft-divider"><span class="text-muted-2">Average rating</span><strong>4.7 / 5</strong></div>
                        <div class="d-flex justify-content-between py-2 soft-divider"><span class="text-muted-2">Delivery radius</span><strong>3–8 km</strong></div>
                        <a href="{{ route('browse') }}" class="btn btn-rb w-100 mt-3">Find a kitchen</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
