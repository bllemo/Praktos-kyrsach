<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Services\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StoreController extends Controller
{
    public function __construct(private Cart $cart) {}

    public function home(Request $request)
    {
        $products = $this->visible()->orderBy('id')->limit(5)->get();

        return view('index', [
            'featured' => $products->first(), 'products' => $products->slice(1),
            ...$this->viewerData($request, $products),
        ]);
    }

    public function catalog(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100', 'category' => 'nullable|integer|exists:categories,id',
            'players' => 'nullable|integer|between:1,100', 'time' => 'nullable|integer|between:1,1440',
            'age' => 'nullable|integer|between:0,99', 'price_from' => 'nullable|integer|between:0,1000000',
            'price_to' => 'nullable|integer|between:0,1000000', 'sort' => 'nullable|in:new,price_up,price_down,name,rating',
        ]);
        $products = $this->visible();
        if (! empty($filters['q'])) {
            $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($filters['q'])).'%';
            $products->where(fn ($query) => $query->whereRaw("lower(name) like ? escape '!'", [$term])
                ->orWhereRaw("lower(description) like ? escape '!'", [$term]));
        }
        foreach (['category' => ['category_id', '='], 'time' => ['play_time', '<='], 'age' => ['age', '<=']] as $name => [$column, $operator]) {
            if (isset($filters[$name])) {
                $products->where($column, $operator, $filters[$name]);
            }
        }
        if (isset($filters['players'])) {
            $products->where('min_players', '<=', $filters['players'])->where('max_players', '>=', $filters['players']);
        }
        if (isset($filters['price_from'])) {
            $products->where('price', '>=', $filters['price_from'] * 100);
        }
        if (isset($filters['price_to'])) {
            $products->where('price', '<=', $filters['price_to'] * 100);
        }

        match ($filters['sort'] ?? 'new') {
            'price_up' => $products->orderBy('price'),
            'price_down' => $products->orderByDesc('price'),
            'rating' => $products->orderByRaw('coalesce(reviews_avg_rating, 0) desc'),
            'name' => $products->orderBy('name'),
            default => $products->latest('id'),
        };

        $page = $products->orderBy('id')->paginate(12)->withQueryString();

        return view('catalog', [
            'products' => $page,
            'categories' => Category::orderBy('name')->get(),
            'filters' => $filters, ...$this->viewerData($request, $page),
        ]);
    }

    public function item(Request $request, Product $product)
    {
        abort_unless($product->is_active, 404);
        $product->load('category')->loadAvg('reviews', 'rating');
        $reviews = $product->reviews()->with('user')->latest('updated_at')->latest('id')->paginate(8)->fragment('reviews');
        $ownReview = $request->user()?->role === 'customer'
            ? Review::where('product_id', $product->id)->where('user_id', $request->user()->id)->first()
            : null;

        return view('item', ['product' => $product, 'reviews' => $reviews, 'ownReview' => $ownReview, ...$this->viewerData($request, [$product])]);
    }

    public function favorites(Request $request)
    {
        $favoriteIds = $request->user()->favoriteProductIds();
        $products = $this->visible()->whereKey($favoriteIds)->orderBy('id')->paginate(12);

        return view('favorite', ['products' => $products, ...$this->viewerData($request, $products, $favoriteIds)]);
    }

    public function favorite(Request $request, Product $product)
    {
        $data = $request->validate(['selected' => 'required|boolean']);
        $pair = ['user_id' => $request->user()->id, 'product_id' => $product->id];
        if ($data['selected']) {
            abort_unless($product->is_active, 404);
            DB::table('favorites')->insertOrIgnore([...$pair, 'created_at' => now(), 'updated_at' => now()]);
        } else {
            DB::table('favorites')->where($pair)->delete();
        }

        return back()->with('status', $data['selected'] ? 'Игра добавлена в избранное.' : 'Игра удалена из избранного.');
    }

    public function review(Request $request, Product $product)
    {
        abort_unless($product->is_active, 404);
        $data = $request->validate(['rating' => 'required|integer|between:1,5', 'body' => 'required|string|max:2000']);
        $review = Review::updateOrCreate(['user_id' => $request->user()->id, 'product_id' => $product->id], $data)->refresh();

        return redirect(route('item', $product).'#reviews')->with('review_status', $review->is_visible
            ? 'Отзыв сохранён и опубликован.'
            : 'Отзыв обновлён. Он скрыт модератором и виден только вам.');
    }

    private function visible()
    {
        return Product::where('is_active', true)->with('category')->withAvg('reviews', 'rating');
    }

    private function viewerData(Request $request, iterable $products, ?array $favoriteIds = null): array
    {
        $cartQuantities = $this->cart->quantities($request);
        $cartOptions = [];
        foreach ($products as $product) {
            $quantity = (int) $cartQuantities->get($product->id, 0);
            $cartOptions[$product->id] = [
                'quantity' => $quantity,
                'canIncrease' => $this->cart->canIncrease($product, $quantity),
            ];
        }

        return [
            'favoriteSelections' => array_fill_keys($favoriteIds ?? $request->user()?->favoriteProductIds() ?? [], true),
            'cartOptions' => $cartOptions,
            'canUseCart' => ! $request->user() || $request->user()->role === 'customer',
        ];
    }
}
