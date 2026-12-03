<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Support\Collection;

class LocationService
{
    /**
     * Haversine distance in kilometres.
     */
    public function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371;

        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return round($earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a)), 2);
    }

    /**
     * @return array{lat: float, lng: float, radius: float}|null
     */
    public function providerCoordinates(User $provider): ?array
    {
        $profile = $provider->providerProfile();

        if (! $profile || $profile->latitude === null || $profile->longitude === null) {
            return null;
        }

        return [
            'lat' => (float) $profile->latitude,
            'lng' => (float) $profile->longitude,
            'radius' => (float) ($profile->service_radius_km ?? 5),
        ];
    }

    public function distanceToProvider(UserAddress $address, User $provider): ?float
    {
        $coords = $this->providerCoordinates($provider);

        if (! $coords || ! $address->hasCoordinates()) {
            return null;
        }

        return $this->distanceKm(
            (float) $address->latitude,
            (float) $address->longitude,
            $coords['lat'],
            $coords['lng'],
        );
    }

    public function providerDeliversTo(User $provider, ?float $lat, ?float $lng): bool
    {
        if ($lat === null || $lng === null) {
            return true;
        }

        $coords = $this->providerCoordinates($provider);

        if (! $coords) {
            return true;
        }

        return $this->distanceKm($lat, $lng, $coords['lat'], $coords['lng']) <= $coords['radius'];
    }

    /**
     * Discover verified providers, optionally filtered by distance from a point.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function nearbyProviders(?float $lat = null, ?float $lng = null, ?string $type = null): Collection
    {
        $providers = User::query()
            ->whereIn('role', ['cook', 'restaurant'])
            ->where('status', 'active')
            ->with(['cookProfile', 'restaurantProfile'])
            ->get();

        $results = $providers->map(function (User $user) use ($lat, $lng) {
            $profile = $user->providerProfile();

            if (! $profile) {
                return null;
            }

            $distance = null;

            if ($lat !== null && $lng !== null && $profile->latitude !== null && $profile->longitude !== null) {
                $distance = $this->distanceKm($lat, $lng, (float) $profile->latitude, (float) $profile->longitude);
            }

            return [
                'user' => $user,
                'profile' => $profile,
                'type' => $user->role->value,
                'name' => $user->providerName(),
                'rating' => (float) ($profile->rating_avg ?? 0),
                'rating_count' => (int) ($profile->rating_count ?? 0),
                'cuisine' => $user->isCook() ? $profile->cuisine_type : $profile->cuisine,
                'address' => $profile->address,
                'radius' => (float) $profile->service_radius_km,
                'distance' => $distance,
                'verified' => (bool) $profile->is_verified,
            ];
        })->filter();

        if ($type) {
            $results = $results->where('type', $type);
        }

        if ($lat !== null && $lng !== null) {
            $results = $results->filter(fn (array $row) => $row['distance'] === null || $row['distance'] <= $row['radius']);
        }

        return $results
            ->sortBy(fn (array $row) => $row['distance'] ?? 9999)
            ->values();
    }
}
