<article class="game-card-new">
    <div class="image-section">
        <div class="game-image-new">
            <a href="{{ route('item', $product) }}"><img class="card-image" src="{{ asset($product->image ?: 'img/img-placeholder.png') }}" alt="{{ $product->name }}" loading="lazy"></a>
        </div>
        <div class="game-uptop">
            <p class="age-rating">{{ $product->age }}+</p>
            @include('partials.favorite-button')
        </div>
    </div>
    <div class="game-info">
        <h3><a href="{{ route('item', $product) }}">{{ $product->name }}</a></h3>
        <p class="genre-tag">{{ $product->category->name }}</p>
        <div class="game-stats">
            <p class="card-stats"><img src="{{ asset('img/players.svg') }}" class="card-icons" alt="Игроки">{{ $product->min_players }}–{{ $product->max_players }}</p>
            <p class="card-stats"><img src="{{ asset('img/clock.svg') }}" class="card-icons" alt="Длительность">{{ $product->play_time }} мин</p>
        </div>
        <div class="rating-box"><p class="rating-value">{{ $product->reviews_avg_rating ? number_format($product->reviews_avg_rating, 1, ',', '') : 'Нет оценок' }}<img src="{{ asset('img/star.svg') }}" class="box-icons" alt=""></p></div>
        <div class="difficulty-box"><p class="difficulty-value">{{ $product->difficulty }}/5<img src="{{ asset('img/champ.svg') }}" class="box-icons" alt="Сложность"></p></div>
        <div class="price-new">@include('partials.money', ['amount' => $product->price])</div>
        @include('partials.cart-button')
    </div>
</article>
