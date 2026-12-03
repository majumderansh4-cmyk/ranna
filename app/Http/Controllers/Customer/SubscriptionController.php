<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\SubscriptionMeal;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\SubscriptionService;
use App\Support\Enums\SubscriptionMealStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function __construct(private SubscriptionService $subscriptions)
    {
    }

    public function index(Request $request): View
    {
        $subscriptions = Subscription::with(['plan', 'provider.cookProfile', 'provider.restaurantProfile', 'address'])
            ->where('customer_id', $request->user()->id)
            ->latest()
            ->paginate(8);

        $upcomingMeals = SubscriptionMeal::with('subscription')
            ->whereHas('subscription', fn ($query) => $query->where('customer_id', $request->user()->id))
            ->whereDate('scheduled_date', '>=', today())
            ->where('status', SubscriptionMealStatus::Scheduled->value)
            ->orderBy('scheduled_date')
            ->take(8)
            ->get();

        return view('customer.subscriptions.index', compact('subscriptions', 'upcomingMeals'));
    }

    public function create(Request $request): View
    {
        $providers = User::query()
            ->whereIn('role', ['cook', 'restaurant'])
            ->where('status', 'active')
            ->with(['cookProfile', 'restaurantProfile'])
            ->get();

        return view('customer.subscriptions.create', [
            'plans' => SubscriptionPlan::active()->get(),
            'providers' => $providers,
            'addresses' => $request->user()->addresses()->orderByDesc('is_default')->get(),
            'preselected' => $request->integer('provider'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'subscription_plan_id' => ['required', 'integer', 'exists:subscription_plans,id'],
            'provider_id' => ['required', 'integer', 'exists:users,id'],
            'delivery_address_id' => ['nullable', 'integer'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'payment_method' => ['required', 'in:cash,upi'],
        ]);

        try {
            $this->subscriptions->create($request->user(), $data);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()->route('customer.subscriptions.index')
            ->with('success', 'Subscription activated. Your meal calendar is ready.');
    }

    public function pause(Request $request, Subscription $subscription): RedirectResponse
    {
        $this->authorizeCustomer($request, $subscription);

        $data = $request->validate([
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->subscriptions->pause(
                $subscription,
                Carbon::parse($data['start_date']),
                Carbon::parse($data['end_date']),
                $data['reason'] ?? null,
            );
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Subscription paused for the selected dates.');
    }

    public function resume(Request $request, Subscription $subscription): RedirectResponse
    {
        $this->authorizeCustomer($request, $subscription);
        $this->subscriptions->resume($subscription);

        return back()->with('success', 'Subscription resumed.');
    }

    public function cancel(Request $request, Subscription $subscription): RedirectResponse
    {
        $this->authorizeCustomer($request, $subscription);
        $this->subscriptions->cancel($subscription);

        return back()->with('success', 'Subscription cancelled.');
    }

    public function skip(Request $request, SubscriptionMeal $meal): RedirectResponse
    {
        abort_unless((int) $meal->subscription->customer_id === (int) $request->user()->id, 403);

        try {
            $this->subscriptions->skipMeal($meal);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Meal skipped.');
    }

    private function authorizeCustomer(Request $request, Subscription $subscription): void
    {
        abort_unless((int) $subscription->customer_id === (int) $request->user()->id, 403);
    }
}
