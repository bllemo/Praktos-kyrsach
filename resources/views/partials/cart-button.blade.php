@if (!auth()->check() || auth()->user()->role === 'customer')
    <form method="post" action="{{ route('cart.change', $product) }}" class="card-action">
        @csrf
        <button class="{{ $class ?? 'add-to-cart-new' }}" name="action" value="add" @disabled(!$product->stock)>{{ $product->stock ? ($label ?? 'В корзину') : 'Нет в наличии' }}</button>
    </form>
@endif
