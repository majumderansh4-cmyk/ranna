<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Models\FoodCategory;
use App\Models\FoodItem;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Services\MenuService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function __construct(private MenuService $menus)
    {
    }

    public function index(Request $request): View
    {
        $menus = Menu::with('items')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('menu_date')
            ->paginate(8);

        return view('provider.menus.index', compact('menus'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateMenu($request);

        $menu = $this->menus->createOrUpdate($request->user(), $data);

        return redirect()->route('provider.menus.show', $menu)
            ->with('success', 'Menu saved. Add your dishes and publish it when ready.');
    }

    public function show(Request $request, Menu $menu): View
    {
        abort_unless((int) $menu->user_id === (int) $request->user()->id, 403);

        $menu->load('items.foodItem');

        return view('provider.menus.show', [
            'menu' => $menu,
            'categories' => FoodCategory::active()->with(['foodItems' => fn ($query) => $query->where('is_active', true)])->get(),
            'foodItems' => FoodItem::active()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Menu $menu): RedirectResponse
    {
        abort_unless((int) $menu->user_id === (int) $request->user()->id, 403);

        $data = $this->validateMenu($request);

        $menu->update([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'cutoff_time' => $data['cutoff_time'] ?? null,
            'is_published' => $request->boolean('is_published'),
        ]);

        return back()->with('success', 'Menu updated.');
    }

    public function publish(Request $request, Menu $menu): RedirectResponse
    {
        abort_unless((int) $menu->user_id === (int) $request->user()->id, 403);

        if ($menu->items()->count() === 0) {
            return back()->with('error', 'Add at least one dish before publishing.');
        }

        $menu->is_published
            ? $this->menus->unpublish($menu)
            : $this->menus->publish($menu);

        return back()->with('success', $menu->is_published ? 'Menu published.' : 'Menu unpublished.');
    }

    public function storeItem(Request $request, Menu $menu): RedirectResponse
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

        $this->menus->addItem($menu, $data);

        return back()->with('success', 'Dish added to the menu.');
    }

    public function destroyItem(Request $request, Menu $menu, MenuItem $item): RedirectResponse
    {
        abort_unless((int) $menu->user_id === (int) $request->user()->id, 403);
        abort_unless((int) $item->menu_id === (int) $menu->id, 404);

        $item->delete();

        return back()->with('success', 'Dish removed.');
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
