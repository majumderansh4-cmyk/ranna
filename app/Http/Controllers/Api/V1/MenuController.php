<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\ApiController;
use App\Models\Menu;
use Illuminate\Http\Request;

class MenuController extends ApiController
{
    public function index(Request $request)
    {
        $query = Menu::published()
            ->whereDate('menu_date', '>=', today())
            ->with(['items', 'provider.cookProfile', 'provider.restaurantProfile'])
            ->orderBy('menu_date');

        if ($request->filled('provider_id')) {
            $query->where('user_id', $request->query('provider_id'));
        }

        if ($request->filled('meal_period')) {
            $query->where('meal_period', $request->query('meal_period'));
        }

        $menus = $query->paginate(15);

        return $this->paginate($menus, [
            'menu_periods' => ['breakfast', 'lunch', 'dinner'],
        ]);
    }

    public function show(Menu $menu)
    {
        abort_unless($menu->is_published, 404);
        abort_unless($menu->menu_date->gte(today()), 404);

        $menu->load(['items', 'provider.cookProfile', 'provider.restaurantProfile']);

        return $this->success([
            'menu' => new \App\Http\Resources\V1\MenuResource($menu),
        ]);
    }
}
