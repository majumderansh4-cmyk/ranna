@extends('layouts.public')

@section('title', 'Contact Ranna Bari')

@section('content')
    <div class="container py-4 py-lg-5">
        <div class="row g-4">
            <div class="col-lg-7">
                <span class="eyebrow">Contact</span>
                <h1 class="section-title mt-2 mb-3">Talk to a human</h1>
                <p class="text-muted-2 mb-4">
                    Questions about an order, a UPI payment, a subscription or joining as a cook?
                    Reach out and our small team will get back to you.
                </p>

                <div class="row g-3">
                    <div class="col-sm-6">
                        <div class="card-rb h-100"><div class="card-body">
                            <div class="stat-icon mb-3"><i class="bi bi-telephone"></i></div>
                            <div class="fw-bold">Call us</div>
                            <div class="text-muted-2 small mb-2">Mon–Sat, 9am – 9pm</div>
                            <a href="tel:{{ $supportPhone ?? '+919830000000' }}" class="fw-bold">{{ $supportPhone ?? '+91 98300 00000' }}</a>
                        </div></div>
                    </div>
                    <div class="col-sm-6">
                        <div class="card-rb h-100"><div class="card-body">
                            <div class="stat-icon saffron mb-3"><i class="bi bi-envelope"></i></div>
                            <div class="fw-bold">Email</div>
                            <div class="text-muted-2 small mb-2">We reply within one working day</div>
                            <a href="mailto:{{ $supportEmail ?? 'hello@rannabari.in' }}" class="fw-bold">{{ $supportEmail ?? 'hello@rannabari.in' }}</a>
                        </div></div>
                    </div>
                    <div class="col-sm-6">
                        <div class="card-rb h-100"><div class="card-body">
                            <div class="stat-icon terracotta mb-3"><i class="bi bi-geo-alt"></i></div>
                            <div class="fw-bold">Visit</div>
                            <div class="text-muted-2 small mb-2">Our kitchen partner hub</div>
                            <div class="fw-bold">Salt Lake, Kolkata</div>
                        </div></div>
                    </div>
                    <div class="col-sm-6">
                        <div class="card-rb h-100"><div class="card-body">
                            <div class="stat-icon blue mb-3"><i class="bi bi-life-preserver"></i></div>
                            <div class="fw-bold">Order support</div>
                            <div class="text-muted-2 small mb-2">Fastest for live orders</div>
                            @auth
                                <a href="{{ auth()->user()->isCustomer() ? route('customer.support.create') : route(auth()->user()->dashboardRoute()) }}" class="fw-bold">Open a support ticket</a>
                            @else
                                <a href="{{ route('login') }}" class="fw-bold">Sign in to open a ticket</a>
                            @endauth
                        </div></div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card-rb">
                    <div class="card-body p-4">
                        <h2 class="h5 mb-3">Before you write</h2>
                        <p class="small text-muted-2">Most answers are already in our help centre.</p>
                        <div class="d-flex flex-column gap-2 mb-4">
                            <a href="{{ route('faq') }}" class="chip"><i class="bi bi-question-circle"></i> Read the FAQ</a>
                            <a href="{{ route('how') }}" class="chip"><i class="bi bi-signpost-split"></i> How ordering works</a>
                            <a href="{{ route('about') }}" class="chip"><i class="bi bi-heart"></i> About Ranna Bari</a>
                        </div>
                        <div class="soft-divider pt-3 small text-muted-2">
                            <div class="fw-bold text-dark mb-1">Payment note</div>
                            UPI payments are verified manually. Keep your transaction reference handy — it helps us resolve payment questions faster.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
