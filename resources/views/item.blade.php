@extends('layout')
@section('title', $product->name)
@section('style', 'item')
@section('content')
<div class="product-page">
    <div class="breadcrumbs"><a href="{{ route('home') }}">Главная</a> » <a href="{{ route('catalog') }}">Каталог</a> » {{ $product->name }}</div>
    <h1>{{ $product->name }}</h1>
    <section class="product-header">
        <div class="product-image"><img src="{{ asset($product->cover()) }}" alt="{{ $product->name }}"></div>
        <div class="product-info">
            <div class="info-grid">
                @foreach (['players' => ['Игроки', $product->min_players.'–'.$product->max_players], 'clock' => ['Время игры', $product->play_time.' мин'], 'age' => ['Возраст', $product->age.'+'], 'tofi' => ['Сложность', $product->difficulty.'/5']] as $icon => [$caption, $value])
                    <div class="info-item"><img src="{{ asset('img/'.$icon.'.svg') }}" class="info-icons" alt=""><p>{{ $caption }}<br>{{ $value }}</p></div>
                @endforeach
            </div>
            <div class="tags"><a class="tag" href="{{ route('catalog', ['category' => $product->category_id]) }}">{{ $product->category->name }}</a></div>
            <div class="availability-info"><p class="availability">В наличии {{ $product->stock }} шт.</p></div>
            <div class="price">@include('partials.money', ['amount' => $product->price])</div>
            <p><a class="review-link" href="#reviews">Отзывы ({{ $reviews->total() }})</a></p>
            <div class="buy-buttons">
                @include('partials.cart-button', ['class' => 'add-to-cart', 'label' => 'Добавить в корзину'])
                @include('partials.favorite-button', ['class' => 'add-to-favorites'])
            </div>
        </div>
    </section>
    <section class="game-section">
        <h2>Об игре</h2>
        <div class="section-content">
            <p>{{ $product->description }}</p>
            @if ($product->publisher)<p>Издатель · {{ $product->publisher }}</p>@endif
        </div>
    </section>
    <section class="reviews-section" id="reviews">
        <h2>Отзывы @if ($product->reviews_avg_rating) · {{ number_format($product->reviews_avg_rating, 1, ',', '') }}/5 @endif</h2>
        @if (session('review_status'))<p class="review-feedback" role="status">{{ session('review_status') }}</p>@endif
        @if ($ownReview && !$ownReview->is_visible)
            <p class="review-feedback">Ваш отзыв скрыт модератором. Его текст доступен в форме ниже.</p>
        @endif
        <div class="review-list">
            @forelse ($reviews as $review)
                <article class="review-card">
                    <div class="review-header"><h3 class="reviewer-name">{{ $review->user->name }} · {{ $review->rating }}/5</h3><p class="review-date">{{ $review->updated_at->format('d.m.Y') }}</p></div>
                    <p class="review-text">{{ $review->body }}</p>
                </article>
            @empty
                <p>Отзывов пока нет.</p>
            @endforelse
        </div>
        @include('partials.pagination', ['paginator' => $reviews])
        @if (auth()->user()?->role === 'customer')
            <form method="post" action="{{ route('reviews.save', $product) }}" class="fields panel">
                @csrf
                <label>Оценка <select name="rating" required>@foreach (range(5, 1) as $rating)<option value="{{ $rating }}" @selected(old('rating', $ownReview?->rating ?? 5) == $rating)>{{ $rating }}</option>@endforeach</select></label>
                <label>Отзыв <textarea name="body" maxlength="2000" rows="3" required>{{ old('body', $ownReview?->body) }}</textarea></label>
                <button class="store-btn">Сохранить отзыв</button>
            </form>
        @elseif (auth()->guest())
            <a class="store-btn" href="{{ route('login') }}">Войти и оставить отзыв</a>
        @endif
    </section>
</div>
@endsection
