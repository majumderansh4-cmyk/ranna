<?php

namespace App\Http\Controllers\Api\V1\Provider;

use App\Http\Controllers\Api\V1\ApiController;
use App\Models\FoodCategory;
use App\Models\FoodItem;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Services\MenuService;
use Illuminate\Http\Request;

class MenuController extends ApiController
{
    public function __construct(private MenuService $menus)
    {
    }

    public function index(Request $request)
    {
        $menus = Menu::with('items')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('menu_date')
            ->paginate(15);

        return $this->paginate($menus);
    }

    public function show(Request $request, Menu $menu)
    {
        abort_unless((int) $menu->user_id === (int) $request->user()->id, 403);

        $menu->load('items.foodItem');

        return $this->success([
            'menu' => new \App\Http\Resources\V1\MenuResource($menu),
            'categories' => FoodCategory::active()
                ->with(['foodItems' => fn ($query) => $query->where('is_active', true)])
                ->get(),
            'food_items' => FoodItem::active()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $menu = $this->menus->createOrUpdate($request->user(), $this->validateMenu($request));

        return $this->success([
            'menu' => new \App\Http\Resources\V1\MenuResource($menu->fresh('items')),
        ], 'Menu saved. Add dishes and publish when ready.', 201);
    }

    public function update(Request $request, Menu $menu)
    {
        abort_unless((int) $menu->user_id === (int) $request->user()->id, 403);

        $data = $this->validateMenu($request);

        $menu->update([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'cutoff_time' => $data['cutoff_time'] ?? null,
            'is_published' => $request->boolean('is_published'),
        ]);

        return $this->success([
            'menu' => new \App\Http\Resources\V1\MenuResource($menu->fresh('items')),
        ], 'Menu updated.');
    }

    public function publish(Request $request, Menu $menu)
    {
        abort_unless((int) $menu->user_id === (int) $request->user()->id, 403);

        if ($menu->items()->count() === 0) {
            return $this->error('Add at least one dish before publishing.', 422);
        }

        $menu->is_published ? $this->menus->unpublish($menu) : $this->menus->publish($menu);

        return $this->success([
            'menu' => new \App\Http\Resources\V1\MenuResource($menu->fresh('items')),
        ], $menu->is_published ? 'Menu published.' : 'Menu unpublished.');
    }

    public function storeItem(Request $request, Menu $menu)
    {
        abort_unless((int) $menu->user_id === (int) $request->user()->id, 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'numeric', 'min:1', 'max:100000'],
            'available_quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            'food_item_id' => ['nullable', 'integer', 'exists:food_items,id'],
            'is_available' => ['nullable', 'boolean'],
        ]);

        $data['is_available'] = $request->boolean('is_available', true);

        $item = $this->menus->addItem($menu, $data);

        return $this->success([
            'item' => new \App\Http\Resources\V1\MenuItemResource($item),
        ], 'Dish added to the menu.', 201);
    }

    public function destroyItem(Request $request, Menu $menu, MenuItem $item)
    {
        abort_unless((int) $menu->user_id === (int) $request->user()->id, 403);
        abort_unless((int) $item->menu_id === (int) $menu->id, 404);

        $item->delete();

        return $this->success(null, 'Dish removed.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateMenu(Request $request): array
    {
        return $request->validate([
            'menu_date' => ['required', 'date', 'after_or_equal:today'],
            'meal_period' => ['required', 'in:breakfast,lunch,dinner'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'cutoff_time' => ['nullable', 'date_format:H:i'],
            'is_published' => ['nullable', 'boolean'],
        ]);
    }
}