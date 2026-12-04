<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\UserAddress;
use Illuminate\Http\Request;

class AddressController extends ApiController
{
    public function index(Request $request)
    {
        return $this->success([
            'addresses' => $request->user()->addresses()
                ->orderByDesc('is_default')
                ->orderByDesc('id')
                ->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateAddress($request);
        $user = $request->user();

        $isFirst = $user->addresses()->count() === 0;
        $isDefault = $isFirst || $request->boolean('is_default');

        if ($isDefault) {
            $user->addresses()->update(['is_default' => false]);
        }

        $address = $user->addresses()->create($data + ['is_default' => $isDefault]);

        if ($isDefault && $user->customerProfile) {
            $user->customerProfile->update(['default_address_id' => $address->id]);
        }

        return $this->success(['address' => $address], 'Delivery address saved.', 201);
    }

    public function update(Request $request, UserAddress $address)
    {
        abort_unless((int) $address->user_id === (int) $request->user()->id, 403);

        $data = $this->validateAddress($request);
        $isDefault = $request->boolean('is_default', $address->is_default);

        if ($isDefault) {
            $request->user()->addresses()->update(['is_default' => false]);
            $request->user()->customerProfile?->update(['default_address_id' => $address->id]);
        }

        $address->update($data + ['is_default' => $isDefault]);

        return $this->success(['address' => $address->fresh()], 'Address updated.');
    }

    public function destroy(Request $request, UserAddress $address)
    {
        abort_unless((int) $address->user_id === (int) $request->user()->id, 403);

        $address->delete();

        return $this->success(null, 'Address removed.');
    }

    public function setDefault(Request $request, UserAddress $address)
    {
        abort_unless((int) $address->user_id === (int) $request->user()->id, 403);

        $request->user()->addresses()->update(['is_default' => false]);
        $address->update(['is_default' => true]);
        $request->user()->customerProfile?->update(['default_address_id' => $address->id]);

        return $this->success(['address' => $address->fresh()], 'Default address updated.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateAddress(Request $request): array
    {
        return $request->validate([
            'label' => ['required', 'string', 'max:30'],
            'recipient_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20'],
            'address_line' => ['required', 'string', 'max:255'],
            'area' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:80'],
            'state' => ['required', 'string', 'max:80'],
            'pincode' => ['required', 'string', 'max:10'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'is_default' => ['nullable', 'boolean'],
        ]);
    }
}
