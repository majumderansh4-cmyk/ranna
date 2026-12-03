<?php

namespace App\Http\Controllers\Delivery;

use App\Http\Controllers\Controller;
use App\Models\DeliveryAssignment;
use App\Services\DeliveryService;
use App\Support\Enums\AssignmentStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssignmentController extends Controller
{
    public function __construct(private DeliveryService $deliveries)
    {
    }

    public function index(Request $request): View
    {
        $assignments = DeliveryAssignment::with(['order.customer', 'order.address', 'order.provider.cookProfile', 'order.provider.restaurantProfile'])
            ->where('delivery_partner_id', $request->user()->id)
            ->latest()
            ->paginate(12);

        return view('delivery.assignments', compact('assignments'));
    }

    public function accept(Request $request, DeliveryAssignment $assignment): RedirectResponse
    {
        $this->authorizeAssignment($request, $assignment);

        try {
            $this->deliveries->accept($assignment);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Delivery accepted. Head to the kitchen for pickup.');
    }

    public function pickup(Request $request, DeliveryAssignment $assignment): RedirectResponse
    {
        $this->authorizeAssignment($request, $assignment);

        try {
            $this->deliveries->pickup($assignment);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Pickup confirmed. Share your live location from this page.');
    }

    public function complete(Request $request, DeliveryAssignment $assignment): RedirectResponse
    {
        $this->authorizeAssignment($request, $assignment);

        try {
            $this->deliveries->complete($assignment);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Delivery completed. Earnings added to your ledger.');
    }

    public function location(Request $request, DeliveryAssignment $assignment): JsonResponse
    {
        $this->authorizeAssignment($request, $assignment);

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
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['ok' => false, 'errors' => $e->errors()], 422);
        }

        return response()->json([
            'ok' => true,
            'recorded_at' => $log->recorded_at?->toIso8601String(),
        ]);
    }

    private function authorizeAssignment(Request $request, DeliveryAssignment $assignment): void
    {
        abort_unless((int) $assignment->delivery_partner_id === (int) $request->user()->id, 403);
    }
}
