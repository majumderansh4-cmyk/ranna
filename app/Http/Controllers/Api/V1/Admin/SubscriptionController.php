<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\ApiController;
use App\Models\Subscription;
use App\Models\SubscriptionMeal;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;

class SubscriptionController extends ApiController
{
    public function __construct(private SubscriptionService $subscriptions)
    {
    }

    public function index(Request $request)
    {
        $subscriptions = Subscription::with(['plan', 'customer', 'provider.cookProfile', 'provider.restaurantProfile', 'address'])
            ->withCount('meals')
            ->when($request->query('status'), fn ($query, $status) => $query->where('status', $status))
            ->latest()
            ->paginate(20);

        return $this->paginate($subscriptions, [
            'total_active' => Subscription::where('status', 'active')->count(),
            'meals_scheduled_today' => SubscriptionMeal::whereDate('scheduled_date', today())->count(),
        ]);
    }

    public function generateMeals(Request $request)
    {
        $created = $this->subscriptions->generateDueMeals();

        return $this->success([
            'generated' => $created,
        ], "Generated {$created} subscription meal(s).");
    }
}