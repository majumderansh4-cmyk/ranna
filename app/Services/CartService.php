<?php

namespace App\Services;

use App\Models\MenuItem;
use App\Models\User;
use Illuminate\Support\Collection;

class CartService
{
    private const KEY = 'cart';

    /**
     * @return array{provider_id: int|null, items: array<int, int>}
     */
    public function raw(): array
    {
        return session(self::KEY, ['provider_id' => null, 'items' => []]);
    }

    public function providerId(): ?int
    {
        return $this->raw()['provider_id'] ?? null;
    }

    public function provider(): ?User
    {
        return $this->providerId() ? User::find($this->providerId()) : null;
    }

    /**
     * @return Collection<int, array{item: MenuItem, quantity: int, line_total: float}>
     */
    public function items(): Collection
    {
        $raw = $this->raw();
        $ids = array_keys($raw['items'] ?? []);

        if (empty($ids)) {
            return collect();
        }

        $menuItems = MenuItem::with(['menu', 'foodItem'])->whereIn('id', $ids)->get()->keyBy('id');

        return collect($raw['items'])
            ->map(function (int $quantity, int $id) use ($menuItems) {
                $item = $menuItems->get($id);

                if (! $item) {
                    return null;
                }

                return [
                    'item' => $item,
                    'quantity' => $quantity,
                    'line_total' => round($item->price * $quantity, 2),
                ];
            })
            ->filter()
            ->values();
    }

    public function count(): int
    {
        return array_sum($this->raw()['items'] ?? []);
    }

    public function subtotal(): float
    {
        return round($this->items()->sum('line_total'), 2);
    }

    public function add(MenuItem $item, int $quantity = 1): bool
    {
        if (! $item->isOrderable()) {
            return false;
        }

        $raw = $this->raw();

        if ($raw['provider_id'] && (int) $raw['provider_id'] !== (int) $item->menu->user_id) {
            $raw = ['provider_id' => (int) $item->menu->user_id, 'items' => []];
        }

        $raw['provider_id'] = (int) $item->menu->user_id;
        $current = $raw['items'][$item->id] ?? 0;
        $newQuantity = min($current + max(1, $quantity), $item->remainingQuantity());

        if ($newQuantity <= 0) {
            return false;
        }

        $raw['items'][$item->id] = $newQuantity;
        session([self::KEY => $raw]);

        return true;
    }

    public function update(MenuItem $item, int $quantity): void
    {
        $raw = $this->raw();

        if ($quantity <= 0) {
            unset($raw['items'][$item->id]);
        } else {
            $raw['items'][$item->id] = min($quantity, max(1, $item->remainingQuantity()));
        }

        if (empty($raw['items'])) {
            $raw = ['provider_id' => null, 'items' => []];
        }

        session([self::KEY => $raw]);
    }

    public function remove(int $menuItemId): void
    {
        $raw = $this->raw();
        unset($raw['items'][$menuItemId]);

        if (empty($raw['items'])) {
            $raw = ['provider_id' => null, 'items' => []];
        }

        session([self::KEY => $raw]);
    }

    public function clear(): void
    {
        session()->forget(self::KEY);
    }
}
