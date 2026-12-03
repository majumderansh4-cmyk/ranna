<?php

namespace Tests\Concerns;

use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\User;
use App\Models\UserAddress;
use App\Support\Enums\MealPeriod;

trait CreatesMarketplace
{
    protected function makeCustomer(array $addressOverrides = []): User
    {
        $customer = User::factory()->customer()->create();

        $address = $customer->addresses()->create(array_merge([
            'label' => 'Home',
            'recipient_name' => $customer->name,
            'phone' => $customer->phone,
            'address_line' => 'Flat 3B, Lake View Apartments',
            'area' => 'Salt Lake Sector 2',
            'city' => 'Kolkata',
            'state' => 'West Bengal',
            'pincode' => '700091',
            'latitude' => 22.5726,
            'longitude' => 88.3639,
            'is_default' => true,
        ], $addressOverrides));

        $customer->customerProfile?->update(['default_address_id' => $address->id]);

        return $customer->fresh(['addresses', 'customerProfile']);
    }

    protected function makeProvider(string $role = 'cook', array $profileOverrides = []): User
    {
        $provider = User::factory()->{$role}()->create();
        $provider->providerProfile()?->update($profileOverrides);

        return $provider->fresh(['cookProfile', 'restaurantProfile']);
    }

    protected function makeMenuItem(User $provider, array $overrides = [], array $menuOverrides = []): MenuItem
    {
        $menu = Menu::firstOrCreate(
            [
                'user_id' => $provider->id,
                'menu_date' => today()->toDateString(),
                'meal_period' => MealPeriod::Lunch->value,
            ],
            array_merge([
                'title' => "Today's lunch",
                'description' => 'Fresh home-style Bengali food.',
                'cutoff_time' => null,
                'is_published' => true,
            ], $menuOverrides),
        );

        return $menu->items()->create(array_merge([
            'name' => 'Bengali Thali',
            'description' => 'Rice, dal, seasonal veg and fish curry.',
            'price' => 200,
            'available_quantity' => 10,
            'reserved_quantity' => 0,
            'is_available' => true,
        ], $overrides));
    }

    protected function addressOf(User $customer): UserAddress
    {
        return $customer->addresses()->orderByDesc('is_default')->firstOrFail();
    }
}
