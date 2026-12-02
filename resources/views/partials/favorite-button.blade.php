@php($selected = in_array($product->id, $favoriteIds))
@if (auth()->user()?->role === 'customer')
    <form method="post" action="{{ route('favorites.change', $product) }}">
        @csrf
        <button class="{{ $class ?? 'favorite-btn' }}" name="selected" value="{{ $selected ? 0 : 1 }}" aria-pressed="{{ $selected ? 'true' : 'false' }}" aria-label="{{ $selected ? 'Убрать из избранного' : 'В избранное' }}">
            <img src="{{ asset($selected ? 'img/heart-active.svg' : 'img/heart.svg') }}" class="heart-icon" alt="">
        </button>
    </form>
@elseif (auth()->guest())
    <a class="{{ $class ?? 'favorite-btn' }}" href="{{ route('login') }}" aria-label="Войдите для избранного"><img src="{{ asset('img/heart.svg') }}" class="heart-icon" alt=""></a>
@endif
