<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\ApiController;
use App\Models\DeliveryAssignment;
use App\Services\DeliveryService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DeliveryController extends ApiController
{
    public function __construct(private DeliveryService $deliveries)
    {
    }

    public function assignments(Request $request)
    {
        $assignments = \App\Models\DeliveryAssignment::with([
            'order.customer',
            'order.address',
            'order.items',
            'order.provider.cookProfile',
            'order.provider.restaurantProfile',
            'latestLocation',
        ])
            ->where('delivery_partner_id', $request->user()->id)
            ->latest()
            ->paginate(15);

        return $this->paginate($assignments);
    }

    public function accept(DeliveryAssignment $assignment, Request $request)
    {
        abort_unless((int) $assignment->delivery_partner_id === (int) $request->user()->id, 403);

        try {
            $accepted = $this->deliveries->accept($assignment);
        } catch (ValidationException $e) {
            return $this->error($e->errors()[array_key_first($e->errors())][0] ?? 'Unable to accept delivery.', 422);
        }

        return $this->success([
            'assignment' => [
                'id' => $accepted->id,
                'order_id' => $accepted->order_id,
                'status' => $accepted->status->value,
                'status_label' => $accepted->status->label(),
            ],
        ], 'Delivery accepted.');
    }

    public function pickup(DeliveryAssignment $assignment, Request $request)
    {
        abort_unless((int) $assignment->delivery_partner_id === (int) $request->user()->id, 403);

        try {
            $picked = $this->deliveries->pickup($assignment->fresh());
        } catch (ValidationException $e) {
            return $this->error($e->errors()[array_key_first($e->errors())][0] ?? 'Unable to confirm pickup.', 422);
        }

        return $this->success([
            'assignment' => [
                'id' => $picked->id,
                'status' => $picked->status->value,
                'picked_up_at' => $picked->picked_up_at?->toIso8601String(),
            ],
        ], 'Pickup confirmed.');
    }

    public function complete(DeliveryAssignment $assignment, Request $request)
    {
        abort_unless((int) $assignment->delivery_partner_id === (int) $request->user()->id, 403);

        try {
            $completed = $this->deliveries->complete($assignment->fresh());
        } catch (ValidationException $e) {
            return $this->error($e->errors()[array_key_first($e->errors())][0] ?? 'Unable to complete delivery.', 422);
        }

        return $this->success([
            'assignment' => [
                'id' => $completed->id,
                'status' => $completed->status->value,
                'delivered_at' => $completed->delivered_at?->toIso8601String(),
            ],
        ], 'Delivery completed.');
    }

    public function location(DeliveryAssignment $assignment, Request $request)
    {
        abort_unless((int) $assignment->delivery_partner_id === (int) $request->user()->id, 403);

        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        try {
            $log = $this->deliveries->updateLocation(
                $assignment,
                (float) $data['latitude'],
                (float) $data['longitude'],
            );
        } catch (ValidationException $e) {
            return $this->error($e->errors()[array_key_first($e->errors())][0] ?? 'Unable to update location.', 422);
        }

        return $this->success([
            'location' => [
                'latitude' => (float) $log->latitude,
                'longitude' => (float) $log->longitude,
                'recorded_at' => $log->recorded_at?->toIso8601String(),
            ],
        ], 'Location updated.');
    }

    public function earnings(Request $request)
    {
        $earnings = \App\Models\FinancialLedgerEntry::where('user_id', $request->user()->id)
            ->where('account', 'delivery')
            ->sum('credit');

        $assignments = \App\Models\DeliveryAssignment::where('delivery_partner_id', $request->user()->id)
            ->where('status', 'delivered')
            ->count();

        return $this->success([
            'total_earnings' => (float) $earnings,
            'completed_deliveries' => $assignments,
        ]);
    }
}
