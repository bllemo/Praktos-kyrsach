<?php

namespace App\Services;

use App\Mail\OrderPlaced;
use App\Models\Order;
use App\Models\Product;
use App\Models\Promocode;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

class Checkout
{
    public const METHODS = ['pickup' => 'Самовывоз', 'courier' => 'Курьер'];

    public function __construct(private Cart $cart) {}

    public function quote(User $user, array $data, bool $lock = false): array
    {
        $quantities = $this->cart->forUser($user->id);
        if ($quantities->isEmpty()) {
            throw ValidationException::withMessages(['cart' => 'Корзина пуста.']);
        }

        $products = Product::whereKey($quantities->keys()->all())->orderBy('id')
            ->when($lock, fn ($query) => $query->lockForUpdate())->get()->keyBy('id');
        $lines = $quantities->map(function ($quantity, $id) use ($products) {
            $product = $products->get($id);
            if (! $product || ! $product->is_active || $product->stock < $quantity) {
                throw ValidationException::withMessages(['cart' => 'Обновите корзину: одна из позиций недоступна в выбранном количестве.']);
            }

            return [
                'product_id' => $product->id, 'product_name' => $product->name,
                'unit_price' => $product->price, 'quantity' => (int) $quantity,
            ];
        })->values()->all();

        $date = now(config('app.timezone'))->toDateString();
        $code = $data['promo'] ?? null;
        $promotion = $code ? Promocode::where('code', $code)->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('valid_from')->orWhere('valid_from', '<=', $date))
            ->where(fn ($query) => $query->whereNull('valid_until')->orWhere('valid_until', '>=', $date))
            ->when($lock, fn ($query) => $query->lockForUpdate())->first() : null;

        if ($code && ! $promotion) {
            throw ValidationException::withMessages(['promo' => 'Промокод недействителен или срок его действия истёк.']);
        }

        $subtotal = array_sum(array_map(fn ($line) => $line['unit_price'] * $line['quantity'], $lines));
        $discount = $promotion ? intdiv($subtotal * $promotion->percent, 100) : 0;
        $afterPromo = $subtotal - $discount;
        $points = (int) ($data['points'] ?? 0);
        $balance = max(0, $this->balance($user));
        if ($points > min($balance, intdiv($afterPromo, 100))) {
            throw ValidationException::withMessages(['points' => 'Уменьшите число списываемых баллов.']);
        }

        $method = $data['delivery_method'] ?? 'pickup';
        $delivery = $method === 'courier' ? (int) config('store.courier_cost') : 0;
        $quote = [
            'promocode_id' => $promotion?->id,
            'subtotal' => $subtotal,
            'promo_discount' => $discount,
            'points_used' => $points,
            'points_earned' => $points ? 0 : intdiv($afterPromo * (int) config('store.bonus_percent'), 10000),
            'delivery_method' => $method,
            'delivery_cost' => $delivery,
            'total' => $afterPromo - $points * 100 + $delivery,
            'lines' => $lines,
        ];

        return [
            ...$quote, 'quantity' => array_sum(array_column($lines, 'quantity')), 'balance' => $balance,
            'fingerprint' => hash('sha256', json_encode($quote, JSON_THROW_ON_ERROR)),
        ];
    }

    public function place(User $user, array $data): Order
    {
        return DB::transaction(function () use ($user, $data) {
            User::query()->lockForUpdate()->findOrFail($user->id);
            $existing = Order::where('user_id', $user->id)->where('checkout_key', $data['checkout_key'])->first();
            if ($existing) {
                return $existing;
            }

            $quote = $this->quote($user, $data, lock: true);
            if (! hash_equals($quote['fingerprint'], $data['fingerprint'])) {
                throw ValidationException::withMessages(['cart' => 'Расчёт обновился. Проверьте сумму и подтвердите заказ ещё раз.']);
            }

            $order = Order::create([
                ...$quote, 'status' => 'placed', 'user_id' => $user->id,
                'checkout_key' => $data['checkout_key'], 'consented_at' => now(),
                'delivery_address' => $data['delivery_address'] ?? null,
            ]);
            $order->items()->createMany($quote['lines']);
            foreach ($quote['lines'] as $line) {
                Product::whereKey($line['product_id'])->decrement('stock', $line['quantity']);
            }
            $movement = $order->points_earned - $order->points_used;
            if ($movement) {
                $this->record($order, $movement, 'checkout');
            }
            DB::table('cart_items')->where('user_id', $user->id)->delete();
            DB::afterCommit(fn () => $this->notify($order, $user));

            return $order;
        }, 3);
    }

    public function balance(User $user): int
    {
        return (int) DB::table('bonus_entries')->where('user_id', $user->id)->sum('points');
    }

    public function updateStatus(Order $order, string $next): void
    {
        DB::transaction(function () use ($order, $next) {
            User::query()->lockForUpdate()->findOrFail($order->user_id);
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            if (! in_array($next, Order::TRANSITIONS[$order->status], true)) {
                throw ValidationException::withMessages(['status' => 'Переход из текущего статуса недоступен.']);
            }

            if ($next === 'cancelled') {
                foreach ($order->items()->orderBy('product_id')->get() as $item) {
                    Product::withTrashed()->whereKey($item->product_id)->increment('stock', $item->quantity);
                }
                $reversal = $order->points_used - $order->points_earned;
                if ($reversal) {
                    $this->record($order, $reversal, 'cancellation');
                }
            }

            $order->update(['status' => $next]);
        }, 3);
    }

    private function record(Order $order, int $points, string $kind): void
    {
        DB::table('bonus_entries')->insert([
            'order_id' => $order->id, 'user_id' => $order->user_id, 'points' => $points,
            'kind' => $kind, 'created_at' => now(),
        ]);
    }

    private function notify(Order $order, User $buyer): void
    {
        $recipients = User::whereIn('role', ['admin', 'manager'])->pluck('email')->prepend($buyer->email)->unique();
        foreach ($recipients as $email) {
            try {
                Mail::to($email)->send(new OrderPlaced($order));
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }
}
