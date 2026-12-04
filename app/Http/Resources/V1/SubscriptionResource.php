<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubscriptionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'subscription_number' => $this->subscription_number,
            'status' => $this->status?->value,
            'meal_period' => $this->meal_period?->value,
            'price_per_meal' => (float) $this->price_per_meal,
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'paused_at' => $this->paused_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'provider' => new UserResource($this->whenLoaded('provider')),
            'plan' => $this->whenLoaded('plan'),
            'address' => $this->whenLoaded('address'),
            'meals' => $this->whenLoaded('meals'),
        ];
    }
}
