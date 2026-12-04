<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\ApiController;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;

class ProviderController extends ApiController
{
    public function __construct(private ActivityLogger $activity)
    {
    }

    public function index(Request $request)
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
            ->paginate(20);

        return $this->paginate($providers);
    }

    public function verify(Request $request, User $user)
    {
        abort_unless($user->isProvider(), 404);

        $profile = $user->providerProfile();

        if (! $profile) {
            return $this->error('This provider has no profile yet.', 422);
        }

        $profile->update(['is_verified' => ! $profile->is_verified]);
        $this->activity->log(
            'provider.verified',
            $profile->is_verified ? "Provider {$user->name} verified" : "Provider {$user->name} unverified",
            $user,
        );

        return $this->success([
            'provider' => new \App\Http\Resources\V1\ProviderResource($user->fresh(['cookProfile', 'restaurantProfile'])),
        ], $profile->is_verified ? 'Provider verified.' : 'Verification removed.');
    }
}