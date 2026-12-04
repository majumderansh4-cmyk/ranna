<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\ApiController;
use App\Models\User;
use App\Services\LocationService;
use Illuminate\Http\Request;

class ProviderController extends ApiController
{
    public function __construct(private LocationService $locations)
    {
    }

    public function index(Request $request)
    {
        $lat = $request->filled('lat') ? (float) $request->query('lat') : null;
        $lng = $request->filled('lng') ? (float) $request->query('lng') : null;
        $type = in_array($request->query('type'), ['cook', 'restaurant'], true)
            ? $request->query('type')
            : null;

        $providers = $this->locations->nearbyProviders($lat, $lng, $type)
            ->filter(fn (array $row) => $row['profile']->latitude !== null && $row['profile']->longitude !== null)
            ->map(fn (array $row) => new \App\Http\Resources\V1\ProviderResource(
                $row['user']->setRelation('distance_km', $row['distance'])
            ))
            ->values();

        return $this->success($providers);
    }

    public function show(User $provider)
    {
        abort_unless($provider->isProvider(), 404);

        $provider->load(['cookProfile', 'restaurantProfile']);

        $menus = \App\Models\Menu::published()
            ->where('user_id', $provider->id)
            ->whereDate('menu_date', '>=', today())
            ->with(['items'])
            ->orderBy('menu_date')
            ->get();

        return $this->success([
            'provider' => new \App\Http\Resources\V1\ProviderResource($provider),
            'menus' => \App\Http\Resources\V1\MenuResource::collection($menus),
        ]);
    }
}
