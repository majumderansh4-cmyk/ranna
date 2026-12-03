@extends('layouts.public')

@section('title', 'Ranna Bari — Ghar-er ranna, delivered')
@section('meta_description', 'Fresh home-style Bengali meals from verified home cooks and neighbourhood kitchens in Kolkata. Order today or plan a weekly tiffin subscription.')

@section('content')
    <div class="container py-4 py-lg-5">
        <section class="hero">
            <div class="row g-4 align-items-center">
                <div class="col-lg-7">
                    <span class="eyebrow"><i class="bi bi-patch-check-fill"></i> Verified home kitchens</span>
                    <h1 class="mt-3 mb-3">
                        Ghar-er ranna,<br>
                        <span style="color: var(--rb-saffron)">delivered warm.</span>
                    </h1>
                    <p class="lead mb-4">
                        Ranna Bari connects you with home cooks and neighbourhood kitchens across
                        Kolkata. Real Bengali food, cooked in small batches, delivered to your door.
                    </p>
                    <div class="d-flex flex-wrap gap-2 mb-4">
                        <a href="{{ route('browse') }}" class="btn btn-saffron btn-lg">
                            <i class="bi bi-geo-alt me-1"></i> Find food near me
                        </a>
                        <button type="button" class="btn btn-outline-light btn-lg rounded-pill px-4" data-geolocate="{{ route('browse') }}">
                            <i class="bi bi-crosshair me-1"></i> Use my location
                        </button>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <div class="hero-stat">
                            <strong>{{ number_format($stats['providers']) }}+</strong>
                            <span>Home kitchens</span>
                        </div>
                        <div class="hero-stat">
                            <strong>{{ number_format($stats['orders']) }}+</strong>
                            <span>Meals delivered</span>
                        </div>
                        <div class="hero-stat">
                            <strong>12h</strong>
                            <span>Advance requests</span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="hero-plate">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="fw-bold">Today's tiffin</span>
                            <span class="badge-soft" style="background: rgba(255,255,255,.15); color:#fff">Freshly cooked</span>
                        </div>
                        @forelse ($todayMenus as $menu)
                            @foreach ($menu->items->take(2) as $item)
                                <div class="dish">
                                    <span class="dish-emoji">{{ $item->foodItem?->food_type?->value === 'non_veg' ? '🍗' : '🍛' }}</span>
                                    <div class="flex-grow-1 min-w-0">
                                        <div class="fw-bold text-truncate">{{ $item->name }}</div>
                                        <div class="small text-muted-2 text-truncate">{{ $menu->provider->providerName() }}</div>
                                    </div>
                                    <span class="fw-bold" style="color: var(--rb-green)">₹{{ number_format($item->price) }}</span>
                                </div>
                            @endforeach
                            @break
                        @empty
                            <div class="dish">
                                <span class="dish-emoji">🍲</span>
                                <div class="flex-grow-1">
                                    <div class="fw-bold">Shorshe Ilish</div>
                                    <div class="small text-muted-2">Cooked fresh today</div>
                                </div>
                                <span class="fw-bold" style="color: var(--rb-green)">₹320</span>
                            </div>
                            <div class="dish">
                                <span class="dish-emoji">🥘</span>
                                <div class="flex-grow-1">
                                    <div class="fw-bold">Kosha Mangsho</div>
                                    <div class="small text-muted-2">Slow-cooked, Sunday special</div>
                                </div>
                                <span class="fw-bold" style="color: var(--rb-green)">₹280</span>
                            </div>
                        @endforelse
                        <div class="d-flex align-items-center gap-2 mt-3 small" style="color: rgba(255,255,255,.7)">
                            <i class="bi bi-clock-history"></i> Order before the daily cutoff for same-day delivery
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="mt-5">
            <div class="section-head mb-3">
                <div>
                    <span class="eyebrow">What are you craving?</span>
                    <h2 class="section-title mb-0">Bengali favourites</h2>
                </div>
                <a href="{{ route('browse') }}" class="btn btn-soft">Browse all kitchens</a>
            </div>
            <div class="row g-3">
                @foreach ($categories as $category)
                    <div class="col-6 col-md-4 col-lg-2">
                        <a href="{{ route('browse') }}?q={{ $category->slug }}" class="category-chip">
                            <span class="emoji">{{ $category->icon ?: '🍽️' }}</span>
                            <span class="name">{{ $category->name }}</span>
                            <span class="count">{{ $category->food_items_count }} dishes</span>
                        </a>
                    </div>
                @endforeach
            </div>
        </section>

        @if ($todayMenus->isNotEmpty())
            <section class="mt-5">
                <div class="section-head mb-3">
                    <div>
                        <span class="eyebrow">Cooked today</span>
                        <h2 class="section-title mb-0">Today's menus</h2>
                    </div>
                </div>
                <div class="row g-4">
                    @foreach ($todayMenus as $menu)
                        <div class="col-md-6 col-xl-4">
                            <div class="card-rb h-100">
                                <div class="card-body d-flex flex-column">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                        <div>
                                            <div class="fw-bold">{{ $menu->provider->providerName() }}</div>
                                            <div class="small text-muted-2">
                                                <i class="bi bi-{{ $menu->meal_period->icon() }} me-1"></i>{{ $menu->meal_period->label() }} · {{ $menu->menu_date->format('d M') }}
                                            </div>
                                        </div>
                                        <span class="badge-soft success">{{ $menu->items->count() }} dishes</span>
                                    </div>
                                    <div class="mb-3">
                                        @foreach ($menu->items->take(3) as $item)
                                            <div class="d-flex justify-content-between gap-2 small py-1">
                                                <span class="text-truncate">{{ $item->name }}</span>
                                                <span class="fw-bold">₹{{ number_format($item->price) }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                    <a href="{{ route('providers.show', $menu->provider) }}" class="btn btn-outline-rb btn-sm mt-auto">
                                        View kitchen
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="mt-5">
            <div class="section-head mb-3">
                <div>
                    <span class="eyebrow">Nearby kitchens</span>
                    <h2 class="section-title mb-0">Home cooks you'll love</h2>
                </div>
                <button type="button" class="btn btn-soft" data-geolocate="{{ route('browse') }}">
                    <i class="bi bi-crosshair me-1"></i> Sort by distance
                </button>
            </div>
            <div class="row g-4">
                @forelse ($providers as $row)
                    <div class="col-md-6 col-lg-4">
                        <x-provider-card :row="$row" :map="true" />
                    </div>
                @empty
                    <div class="col-12">
                        <x-empty icon="🍲" title="No kitchens listed yet" text="Once providers are verified, they will show up here." />
                    </div>
                @endforelse
            </div>
        </section>

        <section class="mt-5">
            <div class="card-rb">
                <div class="card-body p-4 p-lg-5">
                    <div class="row g-4 align-items-center">
                        <div class="col-lg-4">
                            <span class="eyebrow">Simple by design</span>
                            <h2 class="section-title mb-2">From their kitchen to your table</h2>
                            <p class="text-muted-2 mb-0">No middlemen, no cold buffets. Just the food a family would serve you.</p>
                        </div>
                        <div class="col-lg-8">
                            <div class="row g-4">
                                <div class="col-md-4">
                                    <div class="d-flex gap-3">
                                        <span class="step-num">1</span>
                                        <div>
                                            <div class="fw-bold">Find your kitchen</div>
                                            <p class="small text-muted-2 mb-0">Browse verified home cooks near you or share your location.</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="d-flex gap-3">
                                        <span class="step-num">2</span>
                                        <div>
                                            <div class="fw-bold">Order today or plan ahead</div>
                                            <p class="small text-muted-2 mb-0">Pick from the daily menu or request a dish 12 hours in advance.</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="d-flex gap-3">
                                        <span class="step-num">3</span>
                                        <div>
                                            <div class="fw-bold">Track it home</div>
                                            <p class="small text-muted-2 mb-0">Follow your delivery partner live and pay by cash or UPI.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        @if ($testimonials->isNotEmpty())
            <section class="mt-5">
                <div class="section-head mb-3">
                    <div>
                        <span class="eyebrow">From our customers</span>
                        <h2 class="section-title mb-0">Kind words</h2>
                    </div>
                </div>
                <div class="row g-4">
                    @foreach ($testimonials as $review)
                        <div class="col-md-4">
                            <div class="card-rb h-100">
                                <div class="card-body">
                                    <x-stars :rating="$review->overall_rating" />
                                    <p class="mt-3 mb-4">“{{ \Illuminate\Support\Str::limit($review->comment, 160) }}”</p>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="avatar-circle sm">{{ $review->customer?->initials() ?? 'RB' }}</span>
                                        <div>
                                            <div class="fw-bold small">{{ $review->customer?->name ?? 'A happy customer' }}</div>
                                            <div class="small text-muted-2">on {{ $review->provider?->providerName() ?? 'Ranna Bari' }}</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="mt-5">
            <div class="hero" style="padding: clamp(2rem, 4vw, 3.5rem)">
                <div class="row g-4 align-items-center">
                    <div class="col-lg-8">
                        <span class="eyebrow" style="color: var(--rb-saffron)">For home cooks</span>
                        <h2 class="section-title mt-2 mb-2">Your kitchen has a story. Share it.</h2>
                        <p class="lead mb-0">Set your own menu, service radius and capacity. We handle discovery, ordering, delivery and payments.</p>
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        <a href="{{ route('register') }}" class="btn btn-saffron btn-lg">Start cooking with us</a>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
