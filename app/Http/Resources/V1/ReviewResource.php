<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'food_rating' => $this->food_rating,
            'cook_rating' => $this->cook_rating,
            'delivery_rating' => $this->delivery_rating,
            'overall_rating' => (float) $this->overall_rating,
            'comment' => $this->comment,
            'created_at' => $this->created_at?->toIso8601String(),
            'customer' => new UserResource($this->whenLoaded('customer')),
        ];
    }
}
