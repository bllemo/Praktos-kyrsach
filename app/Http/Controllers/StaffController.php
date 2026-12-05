<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Promocode;
use App\Models\Review;
use App\Models\User;
use App\Services\Checkout;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    public function orders(): View
    {
        $orders = Order::with('user', 'items')->latest('id')->paginate(15);
        $stocks = Product::orderBy('stock')->limit(15)->get();
        $totals = Order::where('status', 'completed')->selectRaw('count(*) as completed, coalesce(sum(total),0) as revenue')->first();

        $actions = $orders->getCollection()->mapWithKeys(function (Order $order): array {
            $transitions = Order::TRANSITIONS[$order->status];

            return [$order->id => [
                'options' => array_intersect_key(Order::STATES, array_flip(array_diff($transitions, ['cancelled']))),
                'canCancel' => in_array('cancelled', $transitions, true),
            ]];
        });

        return view('staff.orders', [
            ...compact('orders', 'stocks', 'totals', 'actions'),
            'orderLabels' => Order::STATES,
            'deliveryMethods' => Checkout::METHODS,
        ]);
    }

    public function status(Request $request, Order $order, Checkout $checkout): RedirectResponse
    {
        $data = $request->validate([
            'status' => 'required|in:processing,completed,cancelled',
            'cancellation_reason' => 'exclude_unless:status,cancelled|required|string|max:500',
        ], ['cancellation_reason.required' => 'Укажите причину отмены заказа.']);
        $checkout->updateStatus($order, $data['status'], $data['cancellation_reason'] ?? null);

        return back()->with('status', 'Статус заказа обновлён.');
    }

    public function contact(): never
    {
        abort(404);
    }

    public function catalog(Request $request)
    {
        return view('staff.catalog', [
            'products' => Product::with('category')->orderByDesc('id')->paginate(15),
            'categories' => Category::orderBy('name')->get(),
            'covers' => Product::COVERS,
            'selection' => $request->filled('product') ? Product::findOrFail($request->integer('product')) : new Product,
        ]);
    }

    public function product(Request $request, Product $product)
    {
        $data = $request->validate([
            'category_id' => 'required|integer|exists:categories,id', 'name' => 'required|string|max:140',
            'description' => 'required|string|max:5000', 'publisher' => 'nullable|string|max:100',
            'price_rubles' => 'required|numeric|decimal:0,2|min:1|max:1000000',
            'stock' => 'required|integer|between:0,1000000', 'min_players' => 'required|integer|between:1,100',
            'max_players' => 'required|integer|gte:min_players|max:100', 'play_time' => 'required|integer|between:1,1440',
            'age' => 'required|integer|between:0,99', 'difficulty' => 'required|integer|between:1,5',
            'image' => ['required', Rule::in(array_keys(Product::COVERS))],
            'is_active' => 'required|boolean',
        ]);
        $data['price'] = (int) round($data['price_rubles'] * 100);
        unset($data['price_rubles']);
        $product->fill($data)->save();

        return redirect()->route('staff.catalog')->with('status', 'Карточка сохранена.');
    }

    public function deleteProduct(Product $product)
    {
        $product->delete();

        return redirect()->route('staff.catalog')->with('status', 'Карточка удалена из каталога.');
    }

    public function category(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:100|unique:categories']);

        Category::create($data);

        return back()->with('status', 'Жанр добавлен.');
    }

    public function controls()
    {
        return view('staff.controls', [
            'accounts' => User::orderBy('id')->paginate(15, pageName: 'accounts'),
            'promoForms' => Promocode::orderByDesc('id')->get()->concat([new Promocode]),
            'reviews' => Review::with(['user', 'product'])->latest('id')->paginate(10, pageName: 'reviews'),
        ]);
    }

    public function role(Request $request, User $user)
    {
        abort_if($request->user()->is($user), 403);
        $data = $request->validate(['role' => 'required|in:customer,manager,admin']);
        $user->forceFill($data)->save();

        return back()->with('status', 'Роль изменена.');
    }

    public function promocode(Request $request, Promocode $promocode)
    {
        if (is_string($request->code)) {
            $request->merge(['code' => Str::upper($request->code)]);
        }
        $data = $request->validate([
            'code' => ['required', 'regex:/^[A-Z0-9_-]{2,32}$/', Rule::unique('promocodes')->ignore($promocode->id)],
            'percent' => 'required|integer|between:1,100', 'valid_from' => 'nullable|date_format:Y-m-d',
            'valid_until' => ['nullable', 'date_format:Y-m-d', ...($request->filled('valid_from') ? ['after_or_equal:valid_from'] : [])],
            'is_active' => 'required|boolean',
        ]);
        $promocode->fill($data)->save();

        return back()->with('status', 'Промокод сохранён.');
    }

    public function review(Request $request, Review $review)
    {
        $data = $request->validate(['is_visible' => 'required|boolean']);
        $review->forceFill($data)->save();

        return back()->with('status', 'Видимость отзыва обновлена.');
    }
}
