<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use App\Support\Enums\OrderStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReviewService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Order $order, User $customer, array $data): Review
    {
        if ($order->status !== OrderStatus::Delivered) {
            throw ValidationException::withMessages(['order' => 'Only delivered orders can be reviewed.']);
        }

        if ($order->review()->exists()) {
            throw ValidationException::withMessages(['order' => 'This order has already been reviewed.']);
        }

        $food = (int) $data['food_rating'];
        $cook = (int) $data['cook_rating'];
        $delivery = isset($data['delivery_rating']) ? (int) $data['delivery_rating'] : null;

        $overall = $delivery !== null
            ? round(($food + $cook + $delivery) / 3, 2)
            : round(($food + $cook) / 2, 2);

        $review = DB::transaction(function () use ($order, $customer, $data, $food, $cook, $delivery, $overall) {
            $review = Review::create([
                'order_id' => $order->id,
                'customer_id' => $customer->id,
                'provider_id' => $order->provider_id,
                'delivery_partner_id' => $order->deliveryAssignment?->delivery_partner_id,
                'food_rating' => $food,
                'cook_rating' => $cook,
                'delivery_rating' => $delivery,
                'overall_rating' => $overall,
                'comment' => $data['comment'] ?? null,
            ]);

            $this->refreshProviderRating($order->provider);
            $this->refreshDeliveryRating($review);

            return $review;
        });

        return $review;
    }

    public function refreshProviderRating(User $provider): void
    {
        $profile = $provider->providerProfile();

        if (! $profile) {
            return;
        }

        $average = (float) Review::where('provider_id', $provider->id)->avg('overall_rating');
        $count = (int) Review::where('provider_id', $provider->id)->count();

        $profile->update([
            'rating_avg' => round($average, 2),
            'rating_count' => $count,
        ]);
    }

    public function refreshDeliveryRating(Review $review): void
    {
        if (! $review->delivery_partner_id) {
            return;
        }

        $partner = User::find($review->delivery_partner_id);
        $profile = $partner?->deliveryProfile;

        if (! $profile) {
            return;
        }

        $average = (float) Review::where('delivery_partner_id', $partner->id)
            ->whereNotNull('delivery_rating')
            ->avg('delivery_rating');
        $count = (int) Review::where('delivery_partner_id', $partner->id)
            ->whereNotNull('delivery_rating')
            ->count();

        $profile->update([
            'rating_avg' => round($average, 2),
            'rating_count' => $count,
        ]);
    }
}
