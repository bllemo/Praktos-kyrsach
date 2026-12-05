<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\Cart;
use App\Services\Checkout;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function index(Request $request, Cart $cart, Checkout $checkout)
    {
        $quantities = $cart->quantities($request);
        $products = Product::withTrashed()->whereKey($quantities->keys()->all())->with('category')->orderBy('id')->get();
        $open = $request->user()?->role === 'customer' && ($request->boolean('checkout') || session()->hasOldInput('checkout_key'));
        $quote = null;
        $quoteError = null;
        if ($open) {
            try {
                $quote = $checkout->quote($request->user(), []);
            } catch (ValidationException $exception) {
                $quoteError = $exception->getMessage();
            }
        }
        $lines = $products->map(function (Product $product) use ($quantities, $cart): array {
            $quantity = (int) $quantities[$product->id];

            return [
                'product' => $product,
                'quantity' => $quantity,
                'price' => $product->price * $quantity,
                'visible' => $product->is_active && ! $product->trashed(),
                'available' => $product->is_active && ! $product->trashed() && $product->stock >= $quantity,
                'canIncrease' => $cart->canIncrease($product, $quantity),
            ];
        });

        return view('cart', [
            'lines' => $lines, 'quantityTotal' => $quantities->sum(), 'open' => $open,
            'favoriteSelections' => array_fill_keys($request->user()?->favoriteProductIds() ?? [], true),
            'subtotal' => $lines->sum('price'),
            'deliveryMethods' => Checkout::METHODS,
            'checkoutKey' => (string) Str::uuid(), 'quote' => $quote, 'quoteError' => $quoteError,
        ]);
    }

    public function change(Request $request, Product $product, Cart $cart)
    {
        abort_if($request->user() && $request->user()->role !== 'customer', 403);
        $data = $request->validate(['action' => 'required|in:add,minus,remove']);
        $cart->change($request, $product, $data['action'] === 'minus' ? -1 : 1, $data['action'] === 'remove');

        return back()->with('status', $data['action'] === 'add' ? 'Игра добавлена в корзину.' : 'Корзина обновлена.');
    }

    public function quote(Request $request, Checkout $checkout)
    {
        $quote = $checkout->quote($request->user(), $this->options($request));

        return response()->json(collect($quote)->except(['lines', 'promocode_id']));
    }

    public function place(Request $request, Checkout $checkout)
    {
        $data = $this->options($request) + $request->validate([
            'checkout_key' => 'required|uuid', 'fingerprint' => 'required|alpha_num|size:64',
            'delivery_address' => 'exclude_unless:delivery_method,courier|required|string|max:255',
            'consent' => 'accepted',
        ]);
        $order = $checkout->place($request->user(), $data);

        return redirect(route('profile').'#orders')->with('status', 'Тестовый заказ №'.$order->id.' оформлен.');
    }

    private function options(Request $request): array
    {
        if (is_string($request->promo)) {
            $request->merge(['promo' => Str::upper($request->promo)]);
        }

        return $request->validate([
            'promo' => 'nullable|string|max:32|regex:/^[A-Z0-9_-]+$/',
            'points' => 'nullable|integer|min:0|max:100000000',
            'delivery_method' => 'required|in:pickup,courier',
        ]);
    }
}
