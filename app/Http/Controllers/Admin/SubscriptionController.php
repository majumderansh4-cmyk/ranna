<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\SubscriptionMeal;
use App\Services\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function __construct(private SubscriptionService $subscriptions)
    {
    }

    public function index(Request $request): View
    {
        $subscriptions = Subscription::with(['plan', 'customer', 'provider.cookProfile', 'provider.restaurantProfile', 'address'])
            ->withCount('meals')
            ->when($request->query('status'), fn ($query, $status) => $query->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $totalActive = Subscription::where('status', 'active')->count();
        $mealsScheduled = SubscriptionMeal::whereDate('scheduled_date', today())->count();

        return view('admin.subscriptions.index', compact('subscriptions', 'totalActive', 'mealsScheduled'));
    }

    public function generateMeals(Request $request): RedirectResponse
    {
        $created = $this->subscriptions->generateDueMeals();

        return back()->with('success', "Generated {$created} subscription meal(s) for today.");
    }
}
