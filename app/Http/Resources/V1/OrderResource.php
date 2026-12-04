<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'meal_period' => $this->meal_period?->value,
            'scheduled_date' => $this->scheduled_date?->toDateString(),
            'subtotal' => (float) $this->subtotal,
            'delivery_fee' => (float) $this->delivery_fee,
            'platform_fee' => (float) $this->platform_fee,
            'total' => (float) $this->total,
            'payment_method' => $this->payment_method?->value,
            'payment_status' => $this->payment_status?->value,
            'distance_km' => $this->distance_km ? (float) $this->distance_km : null,
            'notes' => $this->notes,
            'cancellation_reason' => $this->cancellation_reason,
            'placed_at' => $this->placed_at?->toIso8601String(),
            'delivered_at' => $this->delivered_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'customer' => new UserResource($this->whenLoaded('customer')),
            'provider' => new UserResource($this->whenLoaded('provider')),
            'address' => $this->whenLoaded('address'),
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'delivery_assignment' => $this->whenLoaded('deliveryAssignment'),
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
            'review' => $this->whenLoaded('review'),
            'timeline' => $this->timeline(),
        ];
    }
}
