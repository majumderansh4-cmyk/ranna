<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'role' => $this->role?->value,
            'status' => $this->status?->value,
            'avatar' => $this->avatarUrl(),
            'provider_name' => $this->providerProfile() ? $this->providerName() : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
