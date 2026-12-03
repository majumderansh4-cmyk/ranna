<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Models\FoodRequest;
use App\Services\FoodRequestService;
use App\Support\Enums\FoodRequestStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FoodRequestController extends Controller
{
    public function __construct(private FoodRequestService $requests)
    {
    }

    public function index(Request $request): View
    {
        $provider = $request->user();

        $assigned = FoodRequest::with(['customer', 'order'])
            ->where('provider_id', $provider->id)
            ->latest()
            ->paginate(10, ['*'], 'assigned_page');

        $open = FoodRequest::with('customer')
            ->whereNull('provider_id')
            ->where('status', FoodRequestStatus::Pending->value)
            ->latest()
            ->paginate(10, ['*'], 'open_page');

        return view('provider.requests.index', compact('assigned', 'open'));
    }

    public function accept(Request $request, FoodRequest $foodRequest): RedirectResponse
    {
        $this->authorizeRequest($request, $foodRequest);

        try {
            $this->requests->accept($foodRequest, $request->user(), $request->input('note'));
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Request accepted.');
    }

    public function propose(Request $request, FoodRequest $foodRequest): RedirectResponse
    {
        $this->authorizeRequest($request, $foodRequest);

        $data = $request->validate([
            'proposed_price' => ['required', 'numeric', 'min:1', 'max:100000'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->requests->proposePrice($foodRequest, $request->user(), (float) $data['proposed_price'], $data['note'] ?? null);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Price proposal sent to the customer.');
    }

    public function reject(Request $request, FoodRequest $foodRequest): RedirectResponse
    {
        $this->authorizeRequest($request, $foodRequest);

        try {
            $this->requests->reject($foodRequest, $request->user(), $request->input('note'));
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Request declined.');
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
