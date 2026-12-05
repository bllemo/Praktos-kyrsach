@if ($canUseCart)
    <form method="post" action="{{ route('cart.change', $product) }}" class="card-action {{ $cartOptions[$product->id]['quantity'] ? 'in-cart' : '' }}">
        @csrf
        @if ($cartOptions[$product->id]['quantity'])
            <div class="card-quantity" aria-label="Товар в корзине">
                <button class="cart-adjust" name="action" value="minus" aria-label="Уменьшить количество">−</button>
                <span>В корзине {{ $cartOptions[$product->id]['quantity'] }}</span>
                <button class="cart-adjust" name="action" value="add" aria-label="Добавить ещё" @disabled(!$cartOptions[$product->id]['canIncrease'])>+</button>
            </div>
            <button class="cart-clear" name="action" value="remove">Убрать из корзины</button>
        @else
            <button class="{{ $class ?? 'add-to-cart-new' }}" name="action" value="add" @disabled(!$product->stock)>{{ $product->stock ? ($label ?? 'В корзину') : 'Нет в наличии' }}</button>
        @endif
    </form>
@endif
