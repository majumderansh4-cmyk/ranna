<?php

namespace App\Services;

use App\Events\SubscriptionUpdated;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\SubscriptionMeal;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserAddress;
use App\Support\Enums\PaymentMethod;
use App\Support\Enums\PaymentStatus;
use App\Support\Enums\SubscriptionMealStatus;
use App\Support\Enums\SubscriptionStatus;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SubscriptionService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $customer, array $data): Subscription
    {
        $plan = SubscriptionPlan::findOrFail($data['subscription_plan_id']);
        $provider = User::findOrFail($data['provider_id']);
        $address = UserAddress::find($data['delivery_address_id'] ?? null)
            ?? $customer->addresses()->default()->first()
            ?? $customer->addresses()->first();

        if (! $address) {
            throw ValidationException::withMessages(['delivery_address_id' => 'Add a delivery address before subscribing.']);
        }

        $startDate = Carbon::parse($data['start_date'] ?? today());
        $endDate = $startDate->copy()->addDays(max(1, $plan->duration_days) - 1);

        $subscription = DB::transaction(function () use ($customer, $provider, $plan, $address, $startDate, $endDate, $data) {
            $subscription = Subscription::create([
                'subscription_number' => 'SUB-'.now()->format('ymd').'-'.strtoupper(Str::random(5)),
                'customer_id' => $customer->id,
                'provider_id' => $provider->id,
                'subscription_plan_id' => $plan->id,
                'meal_period' => $plan->meal_period,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'price_per_meal' => $plan->price,
                'delivery_address_id' => $address->id,
                'status' => SubscriptionStatus::Active,
            ]);

            $meals = $this->generateMeals($subscription);

            Payment::create([
                'subscription_id' => $subscription->id,
                'customer_id' => $customer->id,
                'amount' => round($meals * $plan->price, 2),
                'method' => PaymentMethod::from($data['payment_method'] ?? PaymentMethod::Cash->value),
                'status' => PaymentStatus::Pending,
            ]);

            return $subscription;
        });

        event(new SubscriptionUpdated($subscription, 'Your meal subscription is active.'));

        return $subscription->fresh(['meals', 'provider', 'plan']);
    }

    public function generateMeals(Subscription $subscription): int
    {
        $created = 0;
        $plan = $subscription->plan;
        $mealsPerWeek = $plan?->meals_per_week ?? 7;
        $date = $subscription->start_date->copy();

        while ($date->lte($subscription->end_date)) {
            $skip = $mealsPerWeek < 7 && $date->dayOfWeek === Carbon::SUNDAY;

            if (! $skip) {
                $existing = SubscriptionMeal::query()
                    ->where('subscription_id', $subscription->id)
                    ->where('meal_period', $subscription->meal_period->value)
                    ->whereDate('scheduled_date', $date->toDateString())
                    ->first();

                if (! $existing) {
                    SubscriptionMeal::create([
                        'subscription_id' => $subscription->id,
                        'scheduled_date' => $date->toDateString(),
                        'meal_period' => $subscription->meal_period->value,
                        'status' => SubscriptionMealStatus::Scheduled,
                        'price' => $subscription->price_per_meal,
                    ]);

                    $created++;
                }
            }

            $date->addDay();
        }

        return $created;
    }

    public function pause(Subscription $subscription, Carbon $start, Carbon $end, ?string $reason = null): Subscription
    {
        if ($subscription->status !== SubscriptionStatus::Active) {
            throw ValidationException::withMessages(['subscription' => 'Only active subscriptions can be paused.']);
        }

        DB::transaction(function () use ($subscription, $start, $end, $reason) {
            $subscription->pauses()->create([
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'reason' => $reason,
            ]);

            $subscription->update([
                'status' => SubscriptionStatus::Paused,
                'paused_at' => now(),
            ]);

            $subscription->meals()
                ->whereDate('scheduled_date', '>=', $start->toDateString())
                ->whereDate('scheduled_date', '<=', $end->toDateString())
                ->where('status', SubscriptionMealStatus::Scheduled->value)
                ->update(['status' => SubscriptionMealStatus::Paused->value]);
        });

        event(new SubscriptionUpdated($subscription->fresh(), 'Your subscription has been paused.'));

        return $subscription->fresh();
    }

    public function resume(Subscription $subscription): Subscription
    {
        DB::transaction(function () use ($subscription) {
            $subscription->update([
                'status' => SubscriptionStatus::Active,
                'paused_at' => null,
            ]);

            $subscription->meals()
                ->where('status', SubscriptionMealStatus::Paused->value)
                ->whereDate('scheduled_date', '>=', today())
                ->update(['status' => SubscriptionMealStatus::Scheduled->value]);
        });

        event(new SubscriptionUpdated($subscription->fresh(), 'Your subscription has resumed.'));

        return $subscription->fresh();
    }

    public function cancel(Subscription $subscription): Subscription
    {
        DB::transaction(function () use ($subscription) {
            $subscription->update([
                'status' => SubscriptionStatus::Cancelled,
                'cancelled_at' => now(),
            ]);

            $subscription->meals()
                ->whereIn('status', [SubscriptionMealStatus::Scheduled->value, SubscriptionMealStatus::Paused->value])
                ->whereDate('scheduled_date', '>=', today())
                ->update(['status' => SubscriptionMealStatus::Cancelled->value]);
        });

        event(new SubscriptionUpdated($subscription->fresh(), 'Your subscription has been cancelled.'));

        return $subscription->fresh();
    }

    public function skipMeal(SubscriptionMeal $meal): SubscriptionMeal
    {
        if ($meal->status !== SubscriptionMealStatus::Scheduled) {
            throw ValidationException::withMessages(['meal' => 'Only scheduled meals can be skipped.']);
        }

        $meal->update(['status' => SubscriptionMealStatus::Skipped]);

        return $meal;
    }

    public function generateDueMeals(?Carbon $date = null): int
    {
        $date ??= today();
        $created = 0;

        Subscription::query()
            ->where('status', SubscriptionStatus::Active->value)
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->with('plan')
            ->each(function (Subscription $subscription) use ($date, &$created) {
                $created += $this->generateMeals($subscription);
            });

        return $created;
    }
}
