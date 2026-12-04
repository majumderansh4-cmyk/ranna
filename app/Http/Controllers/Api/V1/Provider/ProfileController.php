<?php

namespace App\Http\Controllers\Api\V1\Provider;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Resources\V1\ProviderResource;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfileController extends ApiController
{
    public function show(Request $request)
    {
        $user = $request->user();
        $user->load(['cookProfile', 'restaurantProfile']);

        return $this->success([
            'user' => new \App\Http\Resources\V1\UserResource($user),
            'profile' => new ProviderResource($user),
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $user->update($request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($user->id)],
        ]));

        if ($user->isCook()) {
            $data = $request->validate([
                'kitchen_name' => ['required', 'string', 'max:120'],
                'tagline' => ['nullable', 'string', 'max:150'],
                'bio' => ['nullable', 'string', 'max:2000'],
                'cuisine_type' => ['required', 'string', 'max:100'],
                'address' => ['nullable', 'string', 'max:255'],
                'service_radius_km' => ['required', 'numeric', 'min:1', 'max:50'],
                'capacity_per_day' => ['required', 'integer', 'min:1', 'max:500'],
                'latitude' => ['nullable', 'numeric', 'between:-90,90'],
                'longitude' => ['nullable', 'numeric', 'between:-180,180'],
                'is_available' => ['nullable', 'boolean'],
            ]);

            $data['is_available'] = $request->boolean('is_available');
            $user->cookProfile->update($data);
        }

        if ($user->isRestaurant()) {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:120'],
                'description' => ['nullable', 'string', 'max:2000'],
                'cuisine' => ['nullable', 'string', 'max:100'],
                'address' => ['required', 'string', 'max:255'],
                'service_radius_km' => ['required', 'numeric', 'min:1', 'max:50'],
                'opening_time' => ['nullable', 'date_format:H:i'],
                'closing_time' => ['nullable', 'date_format:H:i'],
                'latitude' => ['nullable', 'numeric', 'between:-90,90'],
                'longitude' => ['nullable', 'numeric', 'between:-180,180'],
                'is_open' => ['nullable', 'boolean'],
            ]);

            $data['is_open'] = $request->boolean('is_open');
            $user->restaurantProfile->update($data);
        }

        $user->load(['cookProfile', 'restaurantProfile']);

        return $this->success([
            'user' => new \App\Http\Resources\V1\UserResource($user),
            'profile' => new ProviderResource($user),
        ], 'Profile updated.');
    }
}