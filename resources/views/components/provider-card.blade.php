@props(['row', 'map' => false])

@php
    $provider = $row['user'];
    $profile = $row['profile'];
    $isRestaurant = $row['type'] === 'restaurant';
    $name = $row['name'];
    $cuisine = $row['cuisine'] ?: ($isRestaurant ? 'Multi-cuisine' : 'Bengali home-style');
@endphp

<a href="{{ route('providers.show', $provider) }}" class="provider-card d-block text-reset">
    <div class="provider-cover {{ $isRestaurant ? 'restaurant' : '' }}">
        <span class="cover-emoji">{{ $isRestaurant ? '🍛' : '🍲' }}</span>
        @if ($row['verified'])
            <span class="badge-soft success position-absolute" style="top:.7rem; left:.7rem">
                <i class="bi bi-patch-check-fill"></i> Verified
            </span>
        @endif
        @if ($map && $row['distance'] !== null)
            <span class="badge-soft dark position-absolute" style="top:.7rem; right:.7rem">
                {{ number_format($row['distance'], 1) }} km
            </span>
        @endif
    </div>
    <div class="provider-body">
        <div class="d-flex justify-content-between align-items-start gap-2">
            <div class="min-w-0">
                <div class="provider-name text-truncate">{{ $name }}</div>
                <div class="provider-meta text-truncate">
                    <i class="bi bi-geo-alt"></i> {{ $profile->address ?: 'Kolkata' }}
                </div>
            </div>
            <span class="rating-pill flex-shrink-0">
                <i class="bi bi-star-fill"></i> {{ number_format($row['rating'], 1) }}
            </span>
        </div>
        <div class="d-flex align-items-center justify-content-between gap-2 mt-3">
            <span class="chip" style="pointer-events:none">{{ $isRestaurant ? 'Restaurant' : 'Home cook' }}</span>
            <span class="provider-meta text-truncate">{{ $cuisine }}</span>
        </div>
        <div class="d-flex align-items-center justify-content-between mt-2">
            <span class="small text-muted-2">{{ $row['rating_count'] }} review{{ $row['rating_count'] === 1 ? '' : 's' }}</span>
            <span class="small fw-bold" style="color: var(--rb-green)">View menu <i class="bi bi-arrow-right"></i></span>
        </div>
    </div>
</a>
