<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Review;
use App\Services\OrderService;
use App\Services\ReviewService;
use App\Support\Enums\OrderStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\CreatesMarketplace;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use CreatesMarketplace;
    use RefreshDatabase;

    private function deliveredOrder(): Order
    {
        $customer = $this->makeCustomer();
        $provider = $this->makeProvider();
        $item = $this->makeMenuItem($provider);
        $service = app(OrderService::class);

        $order = $service->createFromCart(
            $customer,
            $this->addressOf($customer),
            [$item->id => 1],
            ['payment_method' => 'cash'],
        );

        foreach ([
            OrderStatus::Accepted,
            OrderStatus::Preparing,
            OrderStatus::ReadyForPickup,
            OrderStatus::PickedUp,
            OrderStatus::OutForDelivery,
            OrderStatus::Delivered,
        ] as $status) {
            $order = $service->transition($order, $status);
        }

        return $order;
    }

    public function test_a_customer_can_review_a_delivered_order(): void
    {
        $order = $this->deliveredOrder();

        $review = app(ReviewService::class)->create($order, $order->customer, [
            'food_rating' => 5,
            'cook_rating' => 4,
            'delivery_rating' => 3,
            'comment' => 'Lovely home-style food.',
        ]);

        $this->assertSame(4.0, $review->overall_rating);
        $this->assertSame('Lovely home-style food.', $review->comment);

        $profile = $order->provider->cookProfile->fresh();
        $this->assertSame(4.0, (float) $profile->rating_avg);
        $this->assertSame(1, $profile->rating_count);
    }

    public function test_an_order_cannot_be_reviewed_twice(): void
    {
        $order = $this->deliveredOrder();
        $service = app(ReviewService::class);

        $service->create($order, $order->customer, [
            'food_rating' => 5,
            'cook_rating' => 5,
        ]);

        $this->expectException(ValidationException::class);

        $service->create($order->fresh(), $order->customer, [
            'food_rating' => 5,
            'cook_rating' => 5,
        ]);
    }

    public function test_an_order_that_has_not_been_delivered_cannot_be_reviewed(): void
    {
        $customer = $this->makeCustomer();
        $item = $this->makeMenuItem($this->makeProvider());
        $order = app(OrderService::class)->createFromCart(
            $customer,
            $this->addressOf($customer),
            [$item->id => 1],
            ['payment_method' => 'cash'],
        );

        $this->expectException(ValidationException::class);

        app(ReviewService::class)->create($order, $customer, [
            'food_rating' => 5,
            'cook_rating' => 5,
        ]);
    }

    public function test_a_customer_can_submit_a_review_through_the_order_page(): void
    {
        $order = $this->deliveredOrder();

        $this->actingAs($order->customer)
            ->post(route('customer.orders.review', $order), [
                'food_rating' => 5,
                'cook_rating' => 5,
                'delivery_rating' => 4,
                'comment' => 'Will order again.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('reviews', [
            'order_id' => $order->id,
            'customer_id' => $order->customer_id,
            'food_rating' => 5,
            'comment' => 'Will order again.',
        ]);

        $this->assertSame(1, Review::where('order_id', $order->id)->count());
    }
}
