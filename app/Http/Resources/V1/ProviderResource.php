<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProviderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $profile = $this->providerProfile();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'role' => $this->role?->value,
            'provider_name' => $this->providerName(),
            'phone' => $this->phone,
            'cuisine' => $profile ? ($this->isCook() ? $profile->cuisine_type : $profile->cuisine) : null,
            'address' => $profile ? $profile->address : null,
            'latitude' => $profile ? (float) $profile->latitude : null,
            'longitude' => $profile ? (float) $profile->longitude : null,
            'service_radius_km' => $profile ? (float) $profile->service_radius_km : null,
            'rating_avg' => $profile ? (float) $profile->rating_avg : 0,
            'rating_count' => $profile ? (int) $profile->rating_count : 0,
            'is_verified' => $profile ? (bool) $profile->is_verified : false,
            'is_available' => $profile ? (bool) $profile->is_available : false,
            'capacity_per_day' => $profile ? $profile->capacity_per_day : null,
            'commission_rate' => $profile ? (float) $profile->commission_rate : null,
            'opening_time' => $profile && $profile->opening_time ? $profile->opening_time->format('H:i') : null,
            'closing_time' => $profile && $profile->closing_time ? $profile->closing_time->format('H:i') : null,
            'avatar' => $this->avatarUrl(),
            'distance_km' => isset($this->distance_km) ? (float) $this->distance_km : null,
        ];
    }
}
