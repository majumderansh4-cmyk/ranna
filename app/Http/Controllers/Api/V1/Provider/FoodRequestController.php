<?php

namespace App\Http\Controllers\Api\V1\Provider;

use App\Http\Controllers\Api\V1\ApiController;
use App\Models\FoodRequest;
use App\Services\FoodRequestService;
use App\Support\Enums\FoodRequestStatus;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class FoodRequestController extends ApiController
{
    public function __construct(private FoodRequestService $requests)
    {
    }

    public function index(Request $request)
    {
        $provider = $request->user();

        $assigned = FoodRequest::with(['customer', 'order'])
            ->where('provider_id', $provider->id)
            ->latest()
            ->paginate(15, ['*'], 'assigned_page');

        $open = FoodRequest::with('customer')
            ->whereNull('provider_id')
            ->where('status', FoodRequestStatus::Pending->value)
            ->latest()
            ->paginate(15, ['*'], 'open_page');

        return response()->json([
            'success' => true,
            'data' => [
                'assigned' => $assigned->items(),
                'open' => $open->items(),
            ],
            'meta' => [
                'assigned' => [
                    'current_page' => $assigned->currentPage(),
                    'last_page' => $assigned->lastPage(),
                    'total' => $assigned->total(),
                ],
                'open' => [
                    'current_page' => $open->currentPage(),
                    'last_page' => $open->lastPage(),
                    'total' => $open->total(),
                ],
            ],
        ]);
    }

    public function accept(Request $request, FoodRequest $foodRequest)
    {
        $this->authorizeRequest($request, $foodRequest);

        try {
            $this->requests->accept($foodRequest, $request->user(), $request->input('note'));
        } catch (ValidationException $e) {
            return $this->error($e->errors()[array_key_first($e->errors())][0] ?? 'Unable to accept request.', 422);
        }

        return $this->success([
            'request' => $foodRequest->fresh(['customer', 'order']),
        ], 'Request accepted.');
    }

    public function propose(Request $request, FoodRequest $foodRequest)
    {
        $this->authorizeRequest($request, $foodRequest);

        $data = $request->validate([
            'proposed_price' => ['required', 'numeric', 'min:1', 'max:100000'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->requests->proposePrice($foodRequest, $request->user(), (float) $data['proposed_price'], $data['note'] ?? null);
        } catch (ValidationException $e) {
            return $this->error($e->errors()[array_key_first($e->errors())][0] ?? 'Unable to propose price.', 422);
        }

        return $this->success([
            'request' => $foodRequest->fresh(['customer']),
        ], 'Price proposal sent to the customer.');
    }

    public function reject(Request $request, FoodRequest $foodRequest)
    {
        $this->authorizeRequest($request, $foodRequest);

        try {
            $this->requests->reject($foodRequest, $request->user(), $request->input('note'));
        } catch (ValidationException $e) {
            return $this->error($e->errors()[array_key_first($e->errors())][0] ?? 'Unable to decline request.', 422);
        }

        return $this->success([
            'request' => $foodRequest->fresh(['customer']),
        ], 'Request declined.');
    }

    private function authorizeRequest(Request $request, FoodRequest $foodRequest): void
    {
        $provider = $request->user();

        abort_unless(
            $foodRequest->provider_id === null || (int) $foodRequest->provider_id === (int) $provider->id,
            403,
        );
    }
}