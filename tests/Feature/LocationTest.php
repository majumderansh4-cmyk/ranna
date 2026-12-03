<?php

namespace Tests\Feature;

use App\Services\LocationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesMarketplace;
use Tests\TestCase;

class LocationTest extends TestCase
{
    use CreatesMarketplace;
    use RefreshDatabase;

    public function test_haversine_distance_is_zero_for_the_same_point(): void
    {
        $distance = app(LocationService::class)->distanceKm(22.5726, 88.3639, 22.5726, 88.3639);

        $this->assertSame(0.0, $distance);
    }

    public function test_one_degree_of_latitude_is_about_111_km(): void
    {
        $distance = app(LocationService::class)->distanceKm(22.0, 88.0, 23.0, 88.0);

        $this->assertGreaterThan(110.0, $distance);
        $this->assertLessThan(112.5, $distance);
    }

    public function test_provider_delivery_radius_is_enforced(): void
    {
        $provider = $this->makeProvider('cook', [
            'latitude' => 22.5726,
            'longitude' => 88.3639,
            'service_radius_km' => 5,
        ]);

        $locations = app(LocationService::class);

        $this->assertTrue($locations->providerDeliversTo($provider, 22.5900, 88.3700));
        $this->assertFalse($locations->providerDeliversTo($provider, 22.9000, 88.6000));
        $this->assertTrue($locations->providerDeliversTo($provider, null, null));
    }

    public function test_the_nearby_api_returns_only_providers_that_can_reach_the_point(): void
    {
        $near = $this->makeProvider('cook', [
            'latitude' => 22.5800,
            'longitude' => 88.3700,
            'service_radius_km' => 5,
        ]);

        $this->makeProvider('restaurant', [
            'latitude' => 22.9000,
            'longitude' => 88.6000,
            'service_radius_km' => 5,
        ]);

        $response = $this->getJson(route('api.providers.nearby', [
            'lat' => 22.5726,
            'lng' => 88.3639,
        ]));

        $response->assertOk()
            ->assertJsonCount(1, 'providers')
            ->assertJsonPath('providers.0.id', $near->id)
            ->assertJsonPath('providers.0.type', 'cook');
    }

    public function test_the_nearby_api_can_filter_by_provider_type(): void
    {
        $cook = $this->makeProvider('cook');
        $restaurant = $this->makeProvider('restaurant');

        $this->getJson(route('api.providers.nearby', [
            'lat' => 22.5726,
            'lng' => 88.3639,
            'type' => 'restaurant',
        ]))
            ->assertOk()
            ->assertJsonCount(1, 'providers')
            ->assertJsonPath('providers.0.id', $restaurant->id);

        $this->getJson(route('api.providers.nearby', [
            'lat' => 22.5726,
            'lng' => 88.3639,
            'type' => 'cook',
        ]))
            ->assertOk()
            ->assertJsonPath('providers.0.id', $cook->id);
    }
}
