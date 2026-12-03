@props(['rating' => 0, 'count' => null, 'size' => ''])

@php
    $rating = round((float) $rating * 2) / 2;
    $full = (int) floor($rating);
    $half = $rating - $full >= 0.5;
@endphp

<span class="rating-stars {{ $size }}">
    @for ($i = 1; $i <= 5; $i++)
        @if ($i <= $full)
            <i class="bi bi-star-fill"></i>
        @elseif ($i === $full + 1 && $half)
            <i class="bi bi-star-half"></i>
        @else
            <i class="bi bi-star off"></i>
        @endif
    @endfor
    @if ($count !== null)
        <span class="text-muted-2 small ms-1">{{ number_format((float) $rating, 1) }} ({{ $count }})</span>
    @endif
</span>
