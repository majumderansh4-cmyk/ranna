<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\ApiController;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\Enums\UserStatus;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends ApiController
{
    public function __construct(private ActivityLogger $activity)
    {
    }

    public function index(Request $request)
    {
        $users = User::query()
            ->when($request->query('q'), function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($request->query('role'), fn ($query, $role) => $query->where('role', $role))
            ->when($request->query('status'), fn ($query, $status) => $query->where('status', $status))
            ->with(['cookProfile', 'restaurantProfile', 'deliveryProfile'])
            ->latest()
            ->paginate(20);

        return $this->paginate($users);
    }

    public function show(User $user)
    {
        $user->load(['cookProfile', 'restaurantProfile', 'deliveryProfile', 'customerProfile']);

        return $this->success([
            'user' => new \App\Http\Resources\V1\UserResource($user),
        ]);
    }

    public function updateStatus(Request $request, User $user)
    {
        $data = $request->validate([
            'status' => ['required', 'in:active,pending,suspended'],
        ]);

        if ((int) $user->id === (int) $request->user()->id) {
            return $this->error('You cannot change your own account status.', 422);
        }

        $user->update(['status' => UserStatus::from($data['status'])]);
        $this->activity->log('user.status', "User {$user->email} set to {$data['status']}", $user);

        return $this->success([
            'user' => new \App\Http\Resources\V1\UserResource($user->fresh()),
        ], "{$user->name} is now {$data['status']}.");
    }
}