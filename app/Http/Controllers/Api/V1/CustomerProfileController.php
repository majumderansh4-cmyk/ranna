<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerProfileController extends ApiController
{
    public function show(Request $request)
    {
        return $this->success([
            'user' => new \App\Http\Resources\V1\UserResource($request->user()),
            'dietary_preferences' => $request->user()->customerProfile?->dietary_preferences,
            'addresses' => $request->user()->addresses()->orderByDesc('is_default')->get(),
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($user->id)],
            'dietary_preferences' => ['nullable', 'string', 'max:150'],
        ]);

        $user->update([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
        ]);

        $user->customerProfile?->update([
            'dietary_preferences' => $data['dietary_preferences'] ?? null,
        ]);

        return $this->success([
            'user' => new \App\Http\Resources\V1\UserResource($user->fresh()),
        ], 'Profile updated.');
    }
}
