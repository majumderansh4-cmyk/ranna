<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\User;
use App\Support\Enums\MealPeriod;
use Illuminate\Support\Facades\DB;

class MenuService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function createOrUpdate(User $provider, array $data): Menu
    {
        return Menu::updateOrCreate(
            [
                'user_id' => $provider->id,
                'menu_date' => $data['menu_date'],
                'meal_period' => $data['meal_period'],
            ],
            [
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'cutoff_time' => $data['cutoff_time'] ?? null,
                'is_published' => (bool) ($data['is_published'] ?? false),
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addItem(Menu $menu, array $data): MenuItem
    {
        return DB::transaction(function () use ($menu, $data) {
            return MenuItem::create([
                'menu_id' => $menu->id,
                'food_item_id' => $data['food_item_id'] ?? null,
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'price' => $data['price'],
                'available_quantity' => $data['available_quantity'] ?? 20,
                'is_available' => (bool) ($data['is_available'] ?? true),
            ]);
        });
    }

    public function publish(Menu $menu): Menu
    {
        $menu->update(['is_published' => true]);

        return $menu;
    }

    public function unpublish(Menu $menu): Menu
    {
        $menu->update(['is_published' => false]);

        return $menu;
    }

    public function todaysMenu(User $provider, ?MealPeriod $period = null): ?Menu
    {
        return Menu::with('items')
            ->where('user_id', $provider->id)
            ->whereDate('menu_date', today())
            ->when($period, fn ($query) => $query->where('meal_period', $period->value))
            ->published()
            ->first();
    }
}
