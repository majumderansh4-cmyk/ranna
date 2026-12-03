<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProviderController extends Controller
{
    public function __construct(private ActivityLogger $activity)
    {
    }

    public function index(Request $request): View
    {
        $providers = User::query()
            ->whereIn('role', ['cook', 'restaurant'])
            ->when($request->query('q'), function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($request->query('verified') === 'pending', function ($query) {
                $query->where(function ($q) {
                    $q->whereHas('cookProfile', fn ($sub) => $sub->where('is_verified', false))
                        ->orWhereHas('restaurantProfile', fn ($sub) => $sub->where('is_verified', false));
                });
            })
            ->when($request->query('verified') === 'verified', function ($query) {
                $query->where(function ($q) {
                    $q->whereHas('cookProfile', fn ($sub) => $sub->where('is_verified', true))
                        ->orWhereHas('restaurantProfile', fn ($sub) => $sub->where('is_verified', true));
                });
            })
            ->with(['cookProfile', 'restaurantProfile'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.providers.index', compact('providers'));
    }

    public function verify(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isProvider(), 404);

        $profile = $user->providerProfile();

        if (! $profile) {
            return back()->with('error', 'This provider has no profile yet.');
        }

        $profile->update(['is_verified' => ! $profile->is_verified]);
        $this->activity->log(
            'provider.verified',
            $profile->is_verified ? "Provider {$user->name} verified" : "Provider {$user->name} unverified",
            $user,
        );

        return back()->with('success', $profile->is_verified ? 'Provider verified.' : 'Verification removed.');
    }
}
