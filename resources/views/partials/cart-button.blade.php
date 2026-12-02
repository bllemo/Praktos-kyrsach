@if (!auth()->check() || auth()->user()->role === 'customer')
    @php($inCart = (int) $cartQuantities->get($product->id, 0))
    <form method="post" action="{{ route('cart.change', $product) }}" class="card-action {{ $inCart ? 'in-cart' : '' }}">
        @csrf
        @if ($inCart)
            <div class="card-quantity" aria-label="Товар в корзине">
                <button class="cart-adjust" name="action" value="minus" aria-label="Уменьшить количество">−</button>
                <span>В корзине {{ $inCart }}</span>
                <button class="cart-adjust" name="action" value="add" aria-label="Добавить ещё" @disabled($inCart >= min($product->stock, \App\Services\Cart::MAX_QUANTITY))>+</button>
            </div>
            <button class="cart-clear" name="action" value="remove">Убрать из корзины</button>
        @else
            <button class="{{ $class ?? 'add-to-cart-new' }}" name="action" value="add" @disabled(!$product->stock)>{{ $product->stock ? ($label ?? 'В корзину') : 'Нет в наличии' }}</button>
        @endif
    </form>
@endif
