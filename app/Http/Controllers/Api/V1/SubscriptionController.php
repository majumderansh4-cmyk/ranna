<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\ApiController;
use App\Models\Subscription;
use App\Models\SubscriptionMeal;
use App\Services\SubscriptionService;
use App\Support\Enums\SubscriptionMealStatus;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SubscriptionController extends ApiController
{
    public function __construct(private SubscriptionService $subscriptions)
    {
    }

    public function index(Request $request)
    {
        $subscriptions = \App\Models\Subscription::with(['plan', 'provider.cookProfile', 'provider.restaurantProfile', 'address'])
            ->where('customer_id', $request->user()->id)
            ->latest()
            ->paginate(15);

        return $this->paginate($subscriptions);
    }

    public function show(Subscription $subscription, Request $request)
    {
        abort_unless((int) $subscription->customer_id === (int) $request->user()->id, 403);

        $subscription->load(['plan', 'provider.cookProfile', 'provider.restaurantProfile', 'address', 'meals']);

        return $this->success([
            'subscription' => new \App\Http\Resources\V1\SubscriptionResource($subscription),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'subscription_plan_id' => ['required', 'integer', 'exists:subscription_plans,id'],
            'provider_id' => ['required', 'integer', 'exists:users,id'],
            'delivery_address_id' => ['required', 'integer', 'exists:user_addresses,id'],
            'start_date' => ['nullable', 'date'],
            'payment_method' => ['required', 'in:cash,upi'],
        ]);

        $address = \App\Models\UserAddress::where('user_id', $request->user()->id)->find($data['delivery_address_id']);

        if (! $address) {
            return $this->error('Please select a valid delivery address.', 422);
        }

        try {
            $subscription = $this->subscriptions->create($request->user(), $data);
        } catch (ValidationException $e) {
            return $this->error($e->errors()[array_key_first($e->errors())][0] ?? 'Unable to create subscription.', 422);
        }

        return $this->success([
            'subscription' => new \App\Http\Resources\V1\SubscriptionResource($subscription->fresh(['meals', 'provider', 'plan'])),
        ], 'Subscription created.', 201);
    }

    public function pause(Subscription $subscription, Request $request)
    {
        abort_unless((int) $subscription->customer_id === (int) $request->user()->id, 403);

        $data = $request->validate([
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $paused = $this->subscriptions->pause(
                $subscription,
                \Illuminate\Support\Carbon::parse($data['start_date']),
                \Illuminate\Support\Carbon::parse($data['end_date']),
                $data['reason'] ?? null,
            );
        } catch (ValidationException $e) {
            return $this->error($e->errors()[array_key_first($e->errors())][0] ?? 'Unable to pause subscription.', 422);
        }

        return $this->success([
            'subscription' => new \App\Http\Resources\V1\SubscriptionResource($paused->fresh()),
        ], 'Subscription paused.');
    }

    public function resume(Subscription $subscription, Request $request)
    {
        abort_unless((int) $subscription->customer_id === (int) $request->user()->id, 403);

        try {
            $resumed = $this->subscriptions->resume($subscription);
        } catch (ValidationException $e) {
            return $this->error($e->errors()[array_key_first($e->errors())][0] ?? 'Unable to resume subscription.', 422);
        }

        return $this->success([
            'subscription' => new \App\Http\Resources\V1\SubscriptionResource($resumed->fresh()),
        ], 'Subscription resumed.');
    }

    public function cancel(Subscription $subscription, Request $request)
    {
        abort_unless((int) $subscription->customer_id === (int) $request->user()->id, 403);

        $cancelled = $this->subscriptions->cancel($subscription);

        return $this->success([
            'subscription' => new \App\Http\Resources\V1\SubscriptionResource($cancelled->fresh()),
        ], 'Subscription cancelled.');
    }

    public function skipMeal(SubscriptionMeal $meal, Request $request)
    {
        abort_unless((int) $meal->subscription->customer_id === (int) $request->user()->id, 403);

        try {
            $skipped = $this->subscriptions->skipMeal($meal);
        } catch (ValidationException $e) {
            return $this->error($e->errors()[array_key_first($e->errors())][0] ?? 'Unable to skip meal.', 422);
        }

        return $this->success([
            'meal' => [
                'id' => $skipped->id,
                'scheduled_date' => $skipped->scheduled_date?->toDateString(),
                'status' => $skipped->status->value,
            ],
        ], 'Meal skipped.');
    }
}
