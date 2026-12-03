<?php

namespace App\Services;

use App\Events\DeliveryLocationUpdated;
use App\Models\DeliveryAssignment;
use App\Models\DeliveryLocationLog;
use App\Models\Order;
use App\Models\User;
use App\Support\Enums\AssignmentStatus;
use App\Support\Enums\OrderStatus;
use Illuminate\Validation\ValidationException;

class DeliveryService
{
    public function __construct(private OrderService $orders)
    {
    }

    public function accept(DeliveryAssignment $assignment): DeliveryAssignment
    {
        if ($assignment->status !== AssignmentStatus::Offered) {
            throw ValidationException::withMessages(['assignment' => 'This delivery is no longer available.']);
        }

        $assignment->update(['status' => AssignmentStatus::Accepted, 'accepted_at' => now()]);

        return $assignment;
    }

    public function pickup(DeliveryAssignment $assignment): DeliveryAssignment
    {
        if ($assignment->status !== AssignmentStatus::Accepted) {
            throw ValidationException::withMessages(['assignment' => 'Accept the delivery before confirming pickup.']);
        }

        $assignment->update(['status' => AssignmentStatus::PickedUp, 'picked_up_at' => now()]);

        if (in_array($assignment->order->status, [OrderStatus::ReadyForPickup, OrderStatus::Assigned], true)) {
            $this->orders->transition($assignment->order, OrderStatus::PickedUp, $assignment->deliveryPartner, 'Picked up by delivery partner');
        }

        return $assignment->fresh();
    }

    public function complete(DeliveryAssignment $assignment): DeliveryAssignment
    {
        if (! in_array($assignment->status, [AssignmentStatus::Accepted, AssignmentStatus::PickedUp], true)) {
            throw ValidationException::withMessages(['assignment' => 'This delivery cannot be completed.']);
        }

        $assignment->update(['status' => AssignmentStatus::Delivered, 'delivered_at' => now()]);

        $this->orders->transition(
            $assignment->order,
            OrderStatus::Delivered,
            $assignment->deliveryPartner,
            'Delivered to customer',
        );

        $assignment->deliveryPartner->deliveryProfile?->increment('total_deliveries');

        return $assignment->fresh();
    }

    public function updateLocation(DeliveryAssignment $assignment, float $latitude, float $longitude): DeliveryLocationLog
    {
        if (! in_array($assignment->status, [AssignmentStatus::Accepted, AssignmentStatus::PickedUp], true)) {
            throw ValidationException::withMessages(['location' => 'Location sharing is only available on active deliveries.']);
        }

        $log = DeliveryLocationLog::create([
            'delivery_assignment_id' => $assignment->id,
            'delivery_partner_id' => $assignment->delivery_partner_id,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'recorded_at' => now(),
        ]);

        $assignment->deliveryPartner->deliveryProfile?->update([
            'current_latitude' => $latitude,
            'current_longitude' => $longitude,
        ]);

        event(new DeliveryLocationUpdated($assignment, $latitude, $longitude));

        return $log;
    }
}
