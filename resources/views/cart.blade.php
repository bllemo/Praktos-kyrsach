@extends('layout')
@section('title', 'Корзина')
@section('style', 'cart')
@if ($open)
    @push('scripts')<script src="{{ asset('assets/checkout.js') }}" defer></script>@endpush
@endif
@section('content')
<div class="cart-container">
    <div class="breadcrumbs"><a href="{{ route('home') }}">Главная</a> » Корзина</div>
    <h1>Корзина</h1>
    <div class="cart-content">
        <section class="cart-items" aria-label="Товары">
            @forelse ($products as $product)
                @php($quantity = $quantities[$product->id])
                <article class="cart-item">
                    <div class="item-image"><img src="{{ asset($product->cover()) }}" class="item-images" alt=""></div>
                    <div class="item-details">
                        <h3>@if ($product->is_active && !$product->trashed())<a href="{{ route('item', $product) }}">{{ $product->name }}</a>@else{{ $product->name }}@endif</h3>
                        <div class="item-tags"><p class="tag">{{ $product->category->name }}</p></div>
                        @if (!$product->is_active || $product->trashed() || $quantity > $product->stock)
                            <p>Позиция недоступна в выбранном количестве.</p>
                        @endif
                        <form class="quantity-controls" method="post" action="{{ route('cart.change', $product) }}">
                            @csrf
                            <button class="qty-btn" name="action" value="minus" aria-label="Уменьшить количество">−</button>
                            <span>{{ $quantity }}</span>
                            <button class="qty-btn" name="action" value="add" aria-label="Увеличить количество" @disabled(!$product->is_active || $product->trashed() || $quantity >= min($product->stock, \App\Services\Cart::MAX_QUANTITY))>+</button>
                        </form>
                    </div>
                    <div class="item-actions">
                        <div class="icon-actions">
                            @if ($product->is_active && !$product->trashed())
                                @include('partials.favorite-button', ['class' => 'cart-favorite-btn'])
                            @endif
                            <form method="post" action="{{ route('cart.change', $product) }}">
                                @csrf
                                <button class="cart-remove-btn" name="action" value="remove" aria-label="Удалить из корзины"><img src="{{ asset('img/trash.svg') }}" class="item-icon" alt=""></button>
                            </form>
                        </div>
                        <p class="item-price">@include('partials.money', ['amount' => $product->price * $quantity])</p>
                    </div>
                </article>
            @empty
                <p class="empty-cart">Корзина пуста. <a href="{{ route('catalog') }}">Перейти в каталог</a></p>
            @endforelse
        </section>
        @if ($products->isNotEmpty())
            <section class="cart-summary">
                <div class="summary-row"><p>Количество товаров</p><p>{{ $quantities->sum() }}</p></div>
                <div class="summary-total"><p>Сумма товаров</p><p>@include('partials.money', ['amount' => $subtotal])</p></div>
                @if (auth()->guest() || auth()->user()->role === 'customer')
                    <a class="checkout-btn store-btn" href="{{ route('checkout.start') }}">Оформить</a>
                @endif
            </section>
        @endif
    </div>
</div>
@if ($open)
    <dialog open class="checkout-dialog" aria-labelledby="checkout-title">
        <div class="checkout-title"><h2 id="checkout-title">Оформление заказа</h2><a href="{{ route('cart') }}" aria-label="Закрыть">×</a></div>
        <p>Демонстрационный заказ без оплаты.</p>
        <form method="post" action="{{ route('checkout.place') }}" data-quote-url="{{ route('checkout.quote') }}" class="fields" id="checkout-form">
            @csrf
            <input type="hidden" name="checkout_key" value="{{ old('checkout_key', $checkoutKey) }}">
            <input type="hidden" name="fingerprint" value="{{ $quote['fingerprint'] ?? '' }}">
            <label>Промокод <input name="promo" value="{{ old('promo') }}" maxlength="32" autocomplete="off"></label>
            <label>Списать баллы <input name="points" type="number" min="0" max="100000000" value="{{ old('points', 0) }}"></label>
            <label>Получение
                <select name="delivery_method">
                    @foreach (\App\Services\Checkout::METHODS as $key => $method)
                        <option value="{{ $key }}" @selected(old('delivery_method', 'pickup') === $key)>{{ $method }}</option>
                    @endforeach
                </select>
            </label>
            <label id="address-field" @if (old('delivery_method', 'pickup') !== 'courier') hidden @endif>Адрес доставки
                <input name="delivery_address" value="{{ old('delivery_address') }}" maxlength="255" autocomplete="street-address">
            </label>
            <dl class="checkout-summary" aria-live="polite">
                <dt>Количество товаров</dt><dd data-value="quantity">{{ $quote['quantity'] ?? '—' }}</dd>
                <dt>Сумма товаров</dt><dd data-value="subtotal">@if ($quote) @include('partials.money', ['amount' => $quote['subtotal']]) @else — @endif</dd>
                <dt>Скидка по промокоду</dt><dd data-value="promo_discount">@if ($quote) @include('partials.money', ['amount' => $quote['promo_discount']]) @else — @endif</dd>
                <dt>Списание баллов</dt><dd data-value="points_used">{{ $quote['points_used'] ?? '—' }}</dd>
                <dt>Начисление баллов</dt><dd data-value="points_earned">{{ $quote['points_earned'] ?? '—' }}</dd>
                <dt>Баланс до оформления</dt><dd data-value="balance">{{ $quote['balance'] ?? '—' }}</dd>
                <dt>Доставка</dt><dd data-value="delivery_cost">@if ($quote) @include('partials.money', ['amount' => $quote['delivery_cost']]) @else — @endif</dd>
                <dt><strong>Итого</strong></dt><dd data-value="total">@if ($quote) @include('partials.money', ['amount' => $quote['total']]) @else — @endif</dd>
            </dl>
            <p class="checkout-error" role="alert" id="quote-error">{{ $quoteError }}</p>
            <label class="inline-field"><input type="checkbox" name="consent" value="1" required @checked(old('consent'))> Согласен на обработку данных для оформления</label>
            <button type="submit" class="store-btn" id="checkout-submit" @disabled(!$quote)>Оплатить</button>
        </form>
    </dialog>
@endif
@endsection
