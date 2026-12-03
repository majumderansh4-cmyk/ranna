<?php

namespace App\Events;

use App\Models\DeliveryAssignment;
use App\Models\Order;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DeliveryAssigned implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Order $order,
        public DeliveryAssignment $assignment,
    ) {
    }

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('orders.'.$this->order->id),
            new PrivateChannel('delivery.'.$this->assignment->id),
            new PrivateChannel('users.'.$this->assignment->delivery_partner_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'delivery.assigned';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'order_id' => $this->order->id,
            'order_number' => $this->order->order_number,
            'assignment_id' => $this->assignment->id,
            'delivery_partner' => $this->assignment->deliveryPartner?->name,
            'phone' => $this->assignment->deliveryPartner?->phone,
            'status' => $this->assignment->status->value,
        ];
    }
}
