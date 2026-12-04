<?php

namespace App\Models;

use App\Support\Enums\Role;
use App\Support\Enums\UserStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'status',
        'avatar',
        'api_token',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'api_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'status' => UserStatus::class,
        ];
    }

    public function customerProfile(): HasOne
    {
        return $this->hasOne(CustomerProfile::class);
    }

    public function cookProfile(): HasOne
    {
        return $this->hasOne(CookProfile::class);
    }

    public function restaurantProfile(): HasOne
    {
        return $this->hasOne(RestaurantProfile::class);
    }

    public function deliveryProfile(): HasOne
    {
        return $this->hasOne(DeliveryProfile::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(UserAddress::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'customer_id');
    }

    public function providerOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'provider_id');
    }

    public function deliveryAssignments(): HasMany
    {
        return $this->hasMany(DeliveryAssignment::class, 'delivery_partner_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'customer_id');
    }

    public function providerSubscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'provider_id');
    }

    public function reviewsWritten(): HasMany
    {
        return $this->hasMany(Review::class, 'customer_id');
    }

    public function reviewsReceived(): HasMany
    {
        return $this->hasMany(Review::class, 'provider_id');
    }

    public function leaves(): HasMany
    {
        return $this->hasMany(CookLeave::class, 'cook_id');
    }

    public function supportTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isCustomer(): bool
    {
        return $this->role === Role::Customer;
    }

    public function isCook(): bool
    {
        return $this->role === Role::Cook;
    }

    public function isRestaurant(): bool
    {
        return $this->role === Role::Restaurant;
    }

    public function isDelivery(): bool
    {
        return $this->role === Role::Delivery;
    }

    public function isProvider(): bool
    {
        return $this->role->isProvider();
    }

    public function hasRole(Role ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function providerProfile(): CookProfile|RestaurantProfile|null
    {
        return $this->isCook() ? $this->cookProfile : ($this->isRestaurant() ? $this->restaurantProfile : null);
    }

    public function providerName(): string
    {
        if ($this->isCook()) {
            return $this->cookProfile?->kitchen_name ?? $this->name;
        }

        if ($this->isRestaurant()) {
            return $this->restaurantProfile?->name ?? $this->name;
        }

        return $this->name;
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name));

        return strtoupper(substr($parts[0] ?? 'R', 0, 1).substr($parts[1] ?? '', 0, 1));
    }

    public function avatarUrl(): string
    {
        if ($this->avatar) {
            return asset('storage/'.$this->avatar);
        }

        return 'https://ui-avatars.com/api/?background=1f6f54&color=fff&bold=true&name='.urlencode($this->name);
    }

    public function dashboardRoute(): string
    {
        return $this->role->dashboardRoute();
    }

    public function isVerifiedProvider(): bool
    {
        $profile = $this->providerProfile();

        return $profile?->is_verified ?? false;
    }
}
