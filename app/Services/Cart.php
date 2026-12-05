<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Cart
{
    public const MAX_QUANTITY = 99;

    public function quantities(Request $request): Collection
    {
        if ($request->user()) {
            return $this->forUser($request->user()->id);
        }

        return collect($request->session()->get('cart', []))->sortKeys();
    }

    public function forUser(int $id): Collection
    {
        return DB::table('cart_items')->where('user_id', $id)->orderBy('product_id')->pluck('quantity', 'product_id');
    }

    public function canIncrease(Product $product, int $quantity): bool
    {
        return $product->is_active && ! $product->trashed()
            && $quantity < min($product->stock, self::MAX_QUANTITY);
    }

    public function change(Request $request, Product $product, int $delta, bool $remove): void
    {
        $user = $request->user();
        if ($user) {
            DB::transaction(function () use ($user, $product, $delta, $remove) {
                User::query()->lockForUpdate()->findOrFail($user->id);
                $product = Product::withTrashed()->findOrFail($product->id);
                $key = ['user_id' => $user->id, 'product_id' => $product->id];
                $current = (int) DB::table('cart_items')->where($key)->value('quantity');
                $new = $remove ? 0 : $this->quantity($product, $current, $delta);
                if ($new) {
                    DB::table('cart_items')->updateOrInsert($key, ['quantity' => $new]);
                } else {
                    DB::table('cart_items')->where($key)->delete();
                }
            }, 3);

            return;
        }

        $items = $request->session()->get('cart', []);
        $new = $remove ? 0 : $this->quantity($product, $items[$product->id] ?? 0, $delta);
        if ($new) {
            $items[$product->id] = $new;
        } else {
            unset($items[$product->id]);
        }
        $request->session()->put('cart', $items);
    }

    public function merge(Request $request): void
    {
        $guest = $request->session()->get('cart', []);
        if (! $guest || $request->user()->role !== 'customer') {
            return;
        }

        DB::transaction(function () use ($request, $guest) {
            $user = $request->user();
            User::query()->lockForUpdate()->findOrFail($user->id);
            $current = $this->forUser($user->id);
            $products = Product::query()->whereKey(array_keys($guest))->where('is_active', true)->get();
            foreach ($products as $product) {
                $saved = (int) $current->get($product->id, 0);
                $quantity = min(self::MAX_QUANTITY, $product->stock, $saved + $guest[$product->id]);
                if ($quantity > $saved) {
                    DB::table('cart_items')->updateOrInsert(
                        ['user_id' => $user->id, 'product_id' => $product->id],
                        ['quantity' => $quantity],
                    );
                }
            }
        }, 3);

        $request->session()->forget('cart');
    }

    private function quantity(Product $product, int $current, int $delta): int
    {
        $quantity = max(0, $current + $delta);
        if ($delta > 0 && ($product->trashed() || ! $product->is_active || $quantity > min($product->stock, self::MAX_QUANTITY))) {
            throw ValidationException::withMessages(['cart' => 'Недостаточно товара для добавления в корзину.']);
        }

        return $quantity;
    }
}
