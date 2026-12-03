<?php

namespace App\Http\Controllers;

use App\Models\FaqCategory;
use App\Models\FoodCategory;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use App\Services\LocationService;
use App\Support\Enums\OrderStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(private LocationService $locations)
    {
    }

    public function index(): View
    {
        $categories = FoodCategory::active()
            ->withCount(['foodItems' => fn ($query) => $query->where('is_active', true)])
            ->get();

        $providers = $this->locations->nearbyProviders()->take(6);
        $todayMenus = Menu::published()
            ->whereDate('menu_date', today())
            ->with(['items', 'provider.cookProfile', 'provider.restaurantProfile'])
            ->latest()
            ->take(6)
            ->get();

        $stats = [
            'providers' => User::whereIn('role', ['cook', 'restaurant'])->count(),
            'customers' => User::where('role', 'customer')->count(),
            'orders' => Order::where('status', OrderStatus::Delivered->value)->count(),
            'meals' => Order::where('status', OrderStatus::Delivered->value)->sum('subtotal'),
        ];

        $testimonials = Review::with(['customer', 'provider.cookProfile', 'provider.restaurantProfile'])
            ->whereNotNull('comment')
            ->latest()
            ->take(3)
            ->get();

        return view('home', compact('categories', 'providers', 'todayMenus', 'stats', 'testimonials'));
    }

    public function browse(Request $request): View
    {
        $lat = $request->filled('lat') ? (float) $request->query('lat') : null;
        $lng = $request->filled('lng') ? (float) $request->query('lng') : null;
        $type = in_array($request->query('type'), ['cook', 'restaurant'], true) ? $request->query('type') : null;

        $providers = $this->locations->nearbyProviders($lat, $lng, $type);
        $categories = FoodCategory::active()->get();

        return view('browse', compact('providers', 'categories', 'lat', 'lng', 'type'));
    }

    public function provider(User $provider): View
    {
        abort_unless($provider->isProvider(), 404);

        $profile = $provider->providerProfile();
        abort_unless($profile, 404);

        $menus = Menu::published()
            ->where('user_id', $provider->id)
            ->whereDate('menu_date', '>=', today())
            ->with(['items'])
            ->orderBy('menu_date')
            ->get();

        $reviews = Review::where('provider_id', $provider->id)
            ->with('customer')
            ->latest()
            ->take(8)
            ->get();

        $ratingBreakdown = [
            'food' => round((float) Review::where('provider_id', $provider->id)->avg('food_rating'), 1),
            'cook' => round((float) Review::where('provider_id', $provider->id)->avg('cook_rating'), 1),
        ];

        return view('provider-profile', compact('provider', 'profile', 'menus', 'reviews', 'ratingBreakdown'));
    }

    public function nearbyApi(Request $request): JsonResponse
    {
        $lat = $request->filled('lat') ? (float) $request->query('lat') : null;
        $lng = $request->filled('lng') ? (float) $request->query('lng') : null;
        $type = in_array($request->query('type'), ['cook', 'restaurant'], true) ? $request->query('type') : null;

        $providers = $this->locations->nearbyProviders($lat, $lng, $type)
            ->filter(fn (array $row) => $row['profile']->latitude !== null && $row['profile']->longitude !== null)
            ->map(fn (array $row) => [
                'id' => $row['user']->id,
                'name' => $row['name'],
                'type' => $row['type'],
                'cuisine' => $row['cuisine'],
                'rating' => $row['rating'],
                'rating_count' => $row['rating_count'],
                'distance' => $row['distance'],
                'radius' => $row['radius'],
                'lat' => (float) $row['profile']->latitude,
                'lng' => (float) $row['profile']->longitude,
                'address' => $row['address'],
                'url' => route('providers.show', $row['user']),
                'verified' => $row['verified'],
            ])
            ->values();

        return response()->json(['providers' => $providers]);
    }

    public function about(): View
    {
        return view('pages.about');
    }

    public function howItWorks(): View
    {
        return view('pages.how-it-works');
    }

    public function faq(): View
    {
        $categories = FaqCategory::with(['faqs' => fn ($query) => $query->where('is_active', true)])
            ->orderBy('sort_order')
            ->get();

        return view('pages.faq', compact('categories'));
    }

    public function contact(): View
    {
        return view('pages.contact');
    }
}
