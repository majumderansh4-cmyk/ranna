<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\ApiController;
use App\Models\User;
use App\Support\Enums\Role;
use App\Support\Enums\UserStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AuthController extends ApiController
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20', 'unique:users,phone'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'role' => ['required', 'in:customer,cook,restaurant,delivery'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => $data['password'],
            'role' => Role::from($data['role']),
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
            'api_token' => Str::random(80),
        ]);

        Auth::login($user);

        return $this->success([
            'user' => new \App\Http\Resources\V1\UserResource($user),
            'api_token' => $user->api_token,
        ], 'Account created successfully.', 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($data)) {
            return $this->error('These credentials do not match our records.', 401);
        }

        $user = Auth::user();

        // Ensure API token exists
        if (! $user->api_token) {
            $user->update(['api_token' => Str::random(80)]);
        }

        return $this->success([
            'user' => new \App\Http\Resources\V1\UserResource($user),
            'api_token' => $user->api_token,
        ]);
    }

    public function me(Request $request)
    {
        return $this->success([
            'user' => new \App\Http\Resources\V1\UserResource($request->user()),
        ]);
    }

    public function logout(Request $request)
    {
        $user = $request->user();

        if ($user) {
            $user->update(['api_token' => null]);
        }

        Auth::logout();

        return $this->success(null, 'Logged out successfully.');
    }
}
