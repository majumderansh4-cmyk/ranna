<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Subscription;
use App\Models\SubscriptionMeal;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\SubscriptionService;
use App\Support\Enums\SubscriptionMealStatus;
use App\Support\Enums\SubscriptionStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\CreatesMarketplace;
use Tests\TestCase;

class SubscriptionTest extends TestCase
{
    use CreatesMarketplace;
    use RefreshDatabase;

    private function plan(array $overrides = []): SubscriptionPlan
    {
        return SubscriptionPlan::create(array_merge([
            'name' => 'Daily Bengali Lunch',
            'meal_period' => 'lunch',
            'duration_days' => 14,
            'meals_per_week' => 7,
            'price' => 85,
            'is_active' => true,
        ], $overrides));
    }

    private function subscribe(User $customer, User $provider, SubscriptionPlan $plan, ?string $startDate = null): Subscription
    {
        return app(SubscriptionService::class)->create($customer, [
            'subscription_plan_id' => $plan->id,
            'provider_id' => $provider->id,
            'delivery_address_id' => $this->addressOf($customer)->id,
            'start_date' => $startDate ?? today()->toDateString(),
            'payment_method' => 'cash',
        ]);
    }

    public function test_creating_a_subscription_generates_meals_and_a_pending_payment(): void
    {
        $customer = $this->makeCustomer();
        $provider = $this->makeProvider();
        $plan = $this->plan(['meals_per_week' => 6]);

        $subscription = $this->subscribe($customer, $provider, $plan, '2026-01-05');

        $this->assertSame(SubscriptionStatus::Active, $subscription->status);
        $this->assertSame('2026-01-05', $subscription->start_date->toDateString());
        $this->assertSame('2026-01-18', $subscription->end_date->toDateString());

        $this->assertSame(12, $subscription->meals()->count());
        $this->assertSame(0, $subscription->meals()->whereDate('scheduled_date', '2026-01-11')->count());
        $this->assertSame(0, $subscription->meals()->whereDate('scheduled_date', '2026-01-18')->count());

        $payment = Payment::where('subscription_id', $subscription->id)->firstOrFail();

        $this->assertSame(1020.0, $payment->amount);
        $this->assertSame('pending', $payment->status->value);
    }

    public function test_meals_per_week_of_seven_includes_sundays(): void
    {
        $subscription = $this->subscribe(
            $this->makeCustomer(),
            $this->makeProvider(),
            $this->plan(['meals_per_week' => 7]),
            '2026-01-05',
        );

        $this->assertSame(14, $subscription->meals()->count());
    }

    public function test_pausing_a_subscription_marks_the_affected_meals_as_paused(): void
    {
        $customer = $this->makeCustomer();
        $subscription = $this->subscribe($customer, $this->makeProvider(), $this->plan());

        $start = today()->addDay();
        $end = today()->addDays(2);

        $paused = app(SubscriptionService::class)->pause($subscription, $start, $end, 'Travelling');

        $this->assertSame(SubscriptionStatus::Paused, $paused->status);
        $this->assertNotNull($paused->paused_at);
        $this->assertSame(2, $paused->meals()->where('status', SubscriptionMealStatus::Paused->value)->count());
        $this->assertDatabaseHas('subscription_pauses', [
            'subscription_id' => $subscription->id,
            'reason' => 'Travelling',
        ]);
    }

    public function test_only_an_active_subscription_can_be_paused(): void
    {
        $customer = $this->makeCustomer();
        $subscription = $this->subscribe($customer, $this->makeProvider(), $this->plan());

        app(SubscriptionService::class)->pause($subscription, today(), today()->addDay());

        $this->expectException(ValidationException::class);

        app(SubscriptionService::class)->pause($subscription->fresh(), today(), today()->addDay());
    }

    public function test_resuming_restores_paused_meals_from_today_onwards(): void
    {
        $customer = $this->makeCustomer();
        $subscription = $this->subscribe($customer, $this->makeProvider(), $this->plan());

        app(SubscriptionService::class)->pause($subscription, today(), today()->addDays(2));
        $resumed = app(SubscriptionService::class)->resume($subscription->fresh());

        $this->assertSame(SubscriptionStatus::Active, $resumed->status);
        $this->assertNull($resumed->paused_at);
        $this->assertSame(0, $resumed->meals()->where('status', SubscriptionMealStatus::Paused->value)->count());
    }

    public function test_a_scheduled_meal_can_be_skipped_only_once(): void
    {
        $customer = $this->makeCustomer();
        $subscription = $this->subscribe($customer, $this->makeProvider(), $this->plan());

        $meal = $subscription->meals()->firstOrFail();

        $skipped = app(SubscriptionService::class)->skipMeal($meal);

        $this->assertSame(SubscriptionMealStatus::Skipped, $skipped->status);

        $this->expectException(ValidationException::class);

        app(SubscriptionService::class)->skipMeal($skipped);
    }

    public function test_cancelling_a_subscription_cancels_upcoming_meals(): void
    {
        $customer = $this->makeCustomer();
        $subscription = $this->subscribe($customer, $this->makeProvider(), $this->plan());

        $cancelled = app(SubscriptionService::class)->cancel($subscription);

        $this->assertSame(SubscriptionStatus::Cancelled, $cancelled->status);
        $this->assertNotNull($cancelled->cancelled_at);
        $this->assertSame(
            $cancelled->meals()->whereDate('scheduled_date', '>=', today())->count(),
            $cancelled->meals()->where('status', SubscriptionMealStatus::Cancelled->value)->count(),
        );
    }

    public function test_due_meals_are_not_duplicated_when_generated_twice(): void
    {
        $customer = $this->makeCustomer();
        $subscription = $this->subscribe($customer, $this->makeProvider(), $this->plan());

        $before = SubscriptionMeal::where('subscription_id', $subscription->id)->count();

        app(SubscriptionService::class)->generateDueMeals(Carbon::parse($subscription->start_date));

        $this->assertSame(
            $before,
            SubscriptionMeal::where('subscription_id', $subscription->id)->count(),
        );
    }
}
