<?php

namespace App\Events;

use App\Models\FoodRequest;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SpecialRequestUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public FoodRequest $foodRequest,
        public string $message,
    ) {
    }

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        $channels = [new PrivateChannel('users.'.$this->foodRequest->customer_id)];

        if ($this->foodRequest->provider_id) {
            $channels[] = new PrivateChannel('users.'.$this->foodRequest->provider_id);
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'food-request.updated';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'request_id' => $this->foodRequest->id,
            'request_number' => $this->foodRequest->request_number,
            'status' => $this->foodRequest->status->value,
            'message' => $this->message,
        ];
    }
}
