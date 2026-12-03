<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\UserAddress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('customer.profile', [
            'user' => $request->user(),
            'addresses' => $request->user()->addresses()->orderByDesc('is_default')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($user->id)],
            'dietary_preferences' => ['nullable', 'string', 'max:150'],
        ]);

        $user->update($data);

        if ($user->customerProfile) {
            $user->customerProfile->update([
                'dietary_preferences' => $data['dietary_preferences'] ?? null,
            ]);
        }

        return back()->with('success', 'Profile updated.');
    }

    public function storeAddress(Request $request): RedirectResponse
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

        return back()->with('success', 'Delivery address saved.');
    }

    public function updateAddress(Request $request, UserAddress $address): RedirectResponse
    {
        abort_unless((int) $address->user_id === (int) $request->user()->id, 403);

        $data = $this->validateAddress($request);

        if ($request->boolean('is_default')) {
            $request->user()->addresses()->update(['is_default' => false]);
            $request->user()->customerProfile?->update(['default_address_id' => $address->id]);
        }

        $address->update($data + ['is_default' => $request->boolean('is_default', $address->is_default)]);

        return back()->with('success', 'Address updated.');
    }

    public function destroyAddress(Request $request, UserAddress $address): RedirectResponse
    {
        abort_unless((int) $address->user_id === (int) $request->user()->id, 403);

        $address->delete();

        return back()->with('success', 'Address removed.');
    }

    public function setDefaultAddress(Request $request, UserAddress $address): RedirectResponse
    {
        abort_unless((int) $address->user_id === (int) $request->user()->id, 403);

        $request->user()->addresses()->update(['is_default' => false]);
        $address->update(['is_default' => true]);
        $request->user()->customerProfile?->update(['default_address_id' => $address->id]);

        return back()->with('success', 'Default address updated.');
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
