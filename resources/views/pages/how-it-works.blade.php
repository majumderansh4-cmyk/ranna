@extends('layouts.public')

@section('title', 'How Ranna Bari works')

@section('content')
    <div class="container py-4 py-lg-5">
        <div class="text-center mb-5" style="max-width: 44rem; margin-inline: auto">
            <span class="eyebrow">How it works</span>
            <h1 class="section-title mt-2">From a home kitchen to your door</h1>
            <p class="text-muted-2 mb-0">A few clear steps, no surprises. Here is exactly what happens after you order.</p>
        </div>

        <div class="row g-4 mb-5">
            @php
                $steps = [
                    ['icon' => 'bi-search', 'title' => '1. Discover a kitchen', 'text' => 'Browse verified home cooks and restaurants. Share your location to sort by distance, or pick your area manually.'],
                    ['icon' => 'bi-journal-text', 'title' => '2. Choose from the daily menu', 'text' => 'Every kitchen publishes a menu with portions, prices and a cutoff time. Add dishes to your tiffin and check out.'],
                    ['icon' => 'bi-chat-square-text', 'title' => '3. Or request a special dish', 'text' => 'Craving something specific? Send a special request at least 12 hours in advance. The cook accepts and proposes a price.'],
                    ['icon' => 'bi-credit-card', 'title' => '4. Pay your way', 'text' => 'Pay cash on delivery or send a UPI reference. Our team verifies UPI payments manually before settlement.'],
                    ['icon' => 'bi-truck', 'title' => '5. Track the delivery', 'text' => 'Once the food is ready, a delivery partner is assigned. Follow their live location on the order page.'],
                    ['icon' => 'bi-star', 'title' => '6. Review honestly', 'text' => 'Rate the food, the cook and the delivery. Reviews help good kitchens stand out.'],
                ];
            @endphp

            @foreach ($steps as $step)
                <div class="col-md-6 col-lg-4">
                    <div class="card-rb h-100">
                        <div class="card-body">
                            <div class="stat-icon mb-3"><i class="bi {{ $step['icon'] }}"></i></div>
                            <h3 class="h5">{{ $step['title'] }}</h3>
                            <p class="text-muted-2 mb-0">{{ $step['text'] }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="card-rb h-100"><div class="card-body">
                    <h2 class="h4 mb-3"><i class="bi bi-calendar2-week me-2" style="color: var(--rb-green)"></i>Tiffin subscriptions</h2>
                    <p class="text-muted-2">For regular meals, subscribe to a weekly or monthly plan. Choose a kitchen, a meal period and a start date. Pause for holidays, skip individual meals, or cancel anytime.</p>
                    <ul class="text-muted-2 small mb-0">
                        <li>Meal calendar generated automatically</li>
                        <li>Pause up to your travel dates</li>
                        <li>Skip a single meal with one tap</li>
                    </ul>
                </div></div>
            </div>
            <div class="col-lg-6">
                <div class="card-rb h-100"><div class="card-body">
                    <h2 class="h4 mb-3"><i class="bi bi-calendar-x me-2" style="color: var(--rb-terracotta)"></i>When a cook takes leave</h2>
                    <p class="text-muted-2">Home cooks are human. If your cook is unwell or travelling, they mark leave in advance. Our admin team arranges a verified replacement cook so your subscription meals are not interrupted, and the proxy cook is compensated fairly.</p>
                    <a href="{{ route('faq') }}" class="btn btn-soft btn-sm">Read the FAQ</a>
                </div></div>
            </div>
        </div>

        <div class="hero mt-5" style="padding: clamp(2rem, 4vw, 3rem)">
            <div class="row g-4 align-items-center">
                <div class="col-lg-8">
                    <h2 class="section-title mb-2">Ready to eat well today?</h2>
                    <p class="lead mb-0">Browse kitchens near you, or send a special request to the cook who makes it best.</p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="{{ route('browse') }}" class="btn btn-saffron btn-lg">Browse kitchens</a>
                </div>
            </div>
        </div>
    </div>
@endsection
