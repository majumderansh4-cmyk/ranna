<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\FoodRequest;
use App\Models\User;
use App\Services\FoodRequestService;
use App\Support\Enums\FoodRequestStatus;
use App\Support\Enums\MealPeriod;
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
        $requests = FoodRequest::with(['provider.cookProfile', 'provider.restaurantProfile', 'order'])
            ->where('customer_id', $request->user()->id)
            ->latest()
            ->paginate(10);

        return view('customer.requests.index', compact('requests'));
    }

    public function create(Request $request): View
    {
        $providers = User::query()
            ->whereIn('role', ['cook', 'restaurant'])
            ->where('status', 'active')
            ->with(['cookProfile', 'restaurantProfile'])
            ->get();

        return view('customer.requests.create', [
            'providers' => $providers,
            'preselected' => $request->integer('provider'),
            'mealPeriods' => MealPeriod::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'dish_name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'meal_period' => ['required', 'in:breakfast,lunch,dinner'],
            'requested_date' => ['required', 'date', 'after_or_equal:today'],
            'requested_time' => ['nullable', 'date_format:H:i'],
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'offered_price' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'provider_id' => ['nullable', 'integer', 'exists:users,id'],
            'customer_note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $foodRequest = $this->requests->create($request->user(), $data);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()->route('customer.requests.index')
            ->with('success', "Special request {$foodRequest->request_number} sent. The cook will respond soon.");
    }

    public function confirm(Request $request, FoodRequest $foodRequest): RedirectResponse
    {
        abort_unless((int) $foodRequest->customer_id === (int) $request->user()->id, 403);

        if ($foodRequest->status === FoodRequestStatus::Converted && $foodRequest->order) {
            return redirect()->route('customer.orders.show', $foodRequest->order);
        }

        try {
            $order = $this->requests->confirmAndConvert($foodRequest, $request->user());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()->route('customer.orders.show', $order)
            ->with('success', 'Price confirmed. Your special request is now an order.');
    }
}
