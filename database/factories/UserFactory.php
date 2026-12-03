<?php

namespace Database\Factories;

use App\Models\User;
use App\Support\Enums\Role;
use App\Support\Enums\UserStatus;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->unique()->numerify('98########'),
            'role' => Role::Customer,
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (User $user): void {
            match ($user->role) {
                Role::Customer => $user->customerProfile()->create(),
                Role::Cook => $user->cookProfile()->create([
                    'kitchen_name' => fake()->company().' Kitchen',
                    'tagline' => 'Fresh Bengali home cooking.',
                    'cuisine_type' => 'Bengali home-style',
                    'service_radius_km' => 10,
                    'latitude' => 22.5726,
                    'longitude' => 88.3639,
                    'address' => 'Salt Lake, Kolkata',
                    'is_verified' => true,
                    'is_available' => true,
                    'capacity_per_day' => 30,
                    'commission_rate' => 15,
                ]),
                Role::Restaurant => $user->restaurantProfile()->create([
                    'name' => fake()->company().' Restaurant',
                    'description' => 'A neighbourhood Bengali kitchen.',
                    'cuisine' => 'Bengali',
                    'address' => 'Salt Lake, Kolkata',
                    'latitude' => 22.5726,
                    'longitude' => 88.3639,
                    'service_radius_km' => 12,
                    'is_verified' => true,
                    'is_open' => true,
                    'commission_rate' => 12,
                ]),
                Role::Delivery => $user->deliveryProfile()->create([
                    'vehicle_type' => 'bike',
                    'vehicle_number' => 'WB 02 AB 1234',
                    'is_available' => true,
                    'current_latitude' => 22.5726,
                    'current_longitude' => 88.3639,
                ]),
                default => null,
            };
        });
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => Role::Admin,
        ]);
    }

    public function customer(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => Role::Customer,
        ]);
    }

    public function cook(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => Role::Cook,
        ]);
    }

    public function restaurant(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => Role::Restaurant,
        ]);
    }

    public function delivery(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => Role::Delivery,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => UserStatus::Suspended,
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
