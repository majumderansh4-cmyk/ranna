<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\Enums\UserStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private ActivityLogger $activity)
    {
    }

    public function index(Request $request): View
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
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:active,pending,suspended'],
        ]);

        if ((int) $user->id === (int) $request->user()->id) {
            return back()->with('error', 'You cannot change your own account status.');
        }

        $user->update(['status' => UserStatus::from($data['status'])]);
        $this->activity->log('user.status', "User {$user->email} set to {$data['status']}", $user);

        return back()->with('success', "{$user->name} is now {$data['status']}.");
    }
}
