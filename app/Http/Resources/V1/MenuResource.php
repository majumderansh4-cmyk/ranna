<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MenuResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'menu_date' => $this->menu_date?->toDateString(),
            'meal_period' => $this->meal_period?->value,
            'cutoff_time' => $this->cutoff_time?->format('H:i:s'),
            'is_published' => $this->is_published,
            'items' => MenuItemResource::collection($this->whenLoaded('items')),
            'lowest_price' => $this->lowestPrice() ? (float) $this->lowestPrice() : null,
            'provider' => new UserResource($this->whenLoaded('provider')),
        ];
    }
}
