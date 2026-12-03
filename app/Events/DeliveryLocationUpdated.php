<?php

namespace App\Events;

use App\Models\DeliveryAssignment;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DeliveryLocationUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public DeliveryAssignment $assignment,
        public float $latitude,
        public float $longitude,
    ) {
    }

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('orders.'.$this->assignment->order_id),
            new PrivateChannel('delivery.'.$this->assignment->id),
            new PrivateChannel('users.'.$this->assignment->order->customer_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'delivery.location';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'order_id' => $this->assignment->order_id,
            'assignment_id' => $this->assignment->id,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'recorded_at' => now()->toIso8601String(),
        ];
    }
}
