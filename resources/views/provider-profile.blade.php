@extends('layouts.public')

@section('title', $provider->providerName().' — Ranna Bari')
@section('meta_description', 'Order home-style food from '.$provider->providerName().' on Ranna Bari.')

@section('content')
    @php
        $isRestaurant = $provider->isRestaurant();
        $coverClass = $isRestaurant ? 'restaurant' : '';
    @endphp

    <div class="container py-4 py-lg-5">
        <div class="card-rb overflow-hidden mb-4">
            <div class="provider-cover {{ $coverClass }}" style="height: 190px">
                <span class="cover-emoji" style="font-size:3.4rem">{{ $isRestaurant ? '🍛' : '🍲' }}</span>
            </div>
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                            <h1 class="h2 mb-0">{{ $provider->providerName() }}</h1>
                            @if ($profile->is_verified)
                                <span class="badge-soft success"><i class="bi bi-patch-check-fill"></i> Verified</span>
                            @endif
                            <span class="badge-soft {{ $isRestaurant ? 'warning' : 'primary' }}">{{ $isRestaurant ? 'Restaurant' : 'Home cook' }}</span>
                        </div>
                        <p class="text-muted-2 mb-2">
                            {{ $isRestaurant ? ($profile->description ?: 'Neighbourhood restaurant on Ranna Bari.') : ($profile->tagline ?: 'Fresh home-style Bengali meals') }}
                        </p>
                        <div class="d-flex flex-wrap gap-3 small text-muted-2">
                            <span><i class="bi bi-geo-alt me-1"></i>{{ $profile->address ?: 'Kolkata' }}</span>
                            <span><i class="bi bi-bicycle me-1"></i>Delivers within {{ number_format((float) $profile->service_radius_km, 1) }} km</span>
                            @if (! $isRestaurant)
                                <span><i class="bi bi-people me-1"></i>{{ $profile->capacity_per_day }} meals a day</span>
                            @endif
                            @if ($isRestaurant && $profile->opening_time)
                                <span><i class="bi bi-clock me-1"></i>{{ \Illuminate\Support\Str::substr($profile->opening_time, 0, 5) }} – {{ \Illuminate\Support\Str::substr((string) $profile->closing_time, 0, 5) }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="text-lg-end">
                        <div class="mb-2">
                            <span class="rating-pill fs-6"><i class="bi bi-star-fill"></i> {{ number_format((float) $profile->rating_avg, 1) }}</span>
                            <span class="small text-muted-2 ms-1">{{ $profile->rating_count }} reviews</span>
                        </div>
                        <div class="d-flex gap-2 flex-wrap justify-content-lg-end">
                            <a href="{{ route('customer.requests.create', ['provider' => $provider->id]) }}" class="btn btn-soft btn-sm">
                                <i class="bi bi-chat-square-text me-1"></i> Request a dish
                            </a>
                            <a href="{{ route('customer.subscriptions.create', ['provider' => $provider->id]) }}" class="btn btn-outline-rb btn-sm">
                                <i class="bi bi-calendar2-week me-1"></i> Subscribe
                            </a>
                        </div>
                    </div>
                </div>

                @if (! $isRestaurant && $profile->bio)
                    <hr class="hr-soft my-4">
                    <p class="mb-0 text-muted-2">{{ $profile->bio }}</p>
                @endif
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <h2 class="h4 mb-3">Menus</h2>

                @forelse ($menus as $menu)
                    <div class="card-rb mb-3">
                        <div class="card-body">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                                <div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge-soft {{ $menu->menu_date->isToday() ? 'success' : 'info' }}">
                                            {{ $menu->menu_date->isToday() ? 'Today' : $menu->menu_date->format('D, d M') }}
                                        </span>
                                        <span class="badge-soft"><i class="bi bi-{{ $menu->meal_period->icon() }} me-1"></i>{{ $menu->meal_period->label() }}</span>
                                    </div>
                                    <h3 class="h5 mt-2 mb-1">{{ $menu->title }}</h3>
                                    @if ($menu->description)
                                        <p class="small text-muted-2 mb-0">{{ $menu->description }}</p>
                                    @endif
                                </div>
                                <div class="text-end small text-muted-2">
                                    @if ($menu->cutoff_time)
                                        <div><i class="bi bi-clock-history me-1"></i>Order by {{ \Illuminate\Support\Str::substr($menu->cutoff_time, 0, 5) }}</div>
                                    @endif
                                    <div>{{ $menu->items->where('is_available', true)->count() }} dishes available</div>
                                </div>
                            </div>

                            <div>
                                @foreach ($menu->items as $item)
                                    <div class="menu-item">
                                        <div class="flex-grow-1 min-w-0">
                                            <div class="d-flex align-items-center gap-2">
                                                @if ($item->foodItem)
                                                    <span class="food-dot {{ $item->foodItem->food_type->dotClass() }}" title="{{ $item->foodItem->food_type->label() }}"></span>
                                                @endif
                                                <span class="item-name">{{ $item->name }}</span>
                                            </div>
                                            @if ($item->description)
                                                <p class="item-desc">{{ $item->description }}</p>
                                            @endif
                                            <div class="small text-muted-2 mt-1">
                                                @if ($item->isOrderable())
                                                    {{ $item->remainingQuantity() }} portions left
                                                @else
                                                    <span class="text-danger">Sold out / unavailable</span>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="text-end">
                                            <div class="price mb-2">₹{{ number_format($item->price) }}</div>
                                            @auth
                                                @if (auth()->user()->isCustomer() && $item->isOrderable())
                                                    <form method="POST" action="{{ route('customer.cart.add', $item) }}" class="js-add-to-cart d-flex align-items-center gap-1">
                                                        @csrf
                                                        <input type="hidden" name="quantity" value="1">
                                                        <button type="submit" class="btn btn-rb btn-sm"><i class="bi bi-plus-lg"></i> Add</button>
                                                    </form>
                                                @endif
                                            @else
                                                <a href="{{ route('login') }}" class="btn btn-outline-rb btn-sm">Sign in to order</a>
                                            @endauth
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="card-rb">
                        <x-empty icon="🍽️" title="No menus published yet" text="This kitchen has not shared an upcoming menu. Try a special request instead." :action-route="route('customer.requests.create', ['provider' => $provider->id])" action-label="Send a request" />
                    </div>
                @endforelse
            </div>

            <div class="col-lg-4">
                <div class="card-rb mb-3">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Ratings</h2>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted-2 small">Food</span>
                            <span class="fw-bold">{{ number_format($ratingBreakdown['food'], 1) }} / 5</span>
                        </div>
                        <div class="progress mb-3" style="height:6px">
                            <div class="progress-bar" style="width: {{ ($ratingBreakdown['food'] / 5) * 100 }}%; background: var(--rb-green)"></div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted-2 small">Cooking &amp; care</span>
                            <span class="fw-bold">{{ number_format($ratingBreakdown['cook'], 1) }} / 5</span>
                        </div>
                        <div class="progress" style="height:6px">
                            <div class="progress-bar" style="width: {{ ($ratingBreakdown['cook'] / 5) * 100 }}%; background: var(--rb-saffron)"></div>
                        </div>
                    </div>
                </div>

                <div class="card-rb">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Recent reviews</h2>
                        @forelse ($reviews as $review)
                            <div class="pb-3 mb-3" style="border-bottom: 1px dashed var(--rb-line)">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="avatar-circle sm">{{ $review->customer?->initials() ?? 'RB' }}</span>
                                        <div class="fw-bold small">{{ $review->customer?->name ?? 'Customer' }}</div>
                                    </div>
                                    <x-stars :rating="$review->overall_rating" />
                                </div>
                                @if ($review->comment)
                                    <p class="small text-muted-2 mt-2 mb-0">{{ $review->comment }}</p>
                                @endif
                                <div class="small text-muted-2 mt-1">{{ $review->created_at->diffForHumans() }}</div>
                            </div>
                        @empty
                            <p class="text-muted-2 small mb-0">No reviews yet. Your first order could be the first story here.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
