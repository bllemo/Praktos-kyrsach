@if (auth()->user()?->role === 'customer')
    <form method="post" action="{{ route('favorites.change', $product) }}">
        @csrf
        <button class="{{ $class ?? 'favorite-btn' }}" name="selected" value="{{ isset($favoriteSelections[$product->id]) ? 0 : 1 }}" aria-pressed="{{ isset($favoriteSelections[$product->id]) ? 'true' : 'false' }}" aria-label="{{ isset($favoriteSelections[$product->id]) ? 'Убрать из избранного' : 'В избранное' }}">
            <img src="{{ asset(isset($favoriteSelections[$product->id]) ? 'img/heart-active.svg' : 'img/heart.svg') }}" class="heart-icon" alt="">
        </button>
    </form>
@elseif (auth()->guest())
    <a class="{{ $class ?? 'favorite-btn' }}" href="{{ route('login') }}" aria-label="Войдите для избранного"><img src="{{ asset('img/heart.svg') }}" class="heart-icon" alt=""></a>
@endif
