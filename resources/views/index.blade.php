@extends('layout')
@section('title', 'Главная')
@section('style', 'index')
@section('content')
    @if ($featured)
        <section class="game-of-month">
            <h2>Игра месяца</h2>
            <div class="game-card">
                <div class="game-image-month"><img src="{{ asset($featured->image ?: 'img/img-placeholder.png') }}" class="game-img-month" alt="{{ $featured->name }}"></div>
                <div class="game-month-info">
                    <h3 class="game-info-h3">{{ $featured->name }}</h3>
                    <p class="game-description">{{ $featured->description }}</p>
                    <div class="game-chars">
                        <p class="char-icons"><img src="{{ asset('img/players.svg') }}" class="char-icon" alt="Игроки">{{ $featured->min_players }}–{{ $featured->max_players }}</p>
                        <p class="char-icons"><img src="{{ asset('img/clock.svg') }}" class="char-icon" alt="Длительность">{{ $featured->play_time }} мин</p>
                    </div>
                    <div class="price">@include('partials.money', ['amount' => $featured->price])</div>
                    <div class="buttons">
                        @include('partials.cart-button', ['product' => $featured, 'class' => 'add-to-cart', 'label' => 'Добавить в корзину'])
                        <a class="details" href="{{ route('item', $featured) }}">Подробнее</a>
                    </div>
                </div>
            </div>
        </section>
        <section class="new-releases">
            <h2>Популярные</h2>
            <div class="games-grid">
                @forelse ($products as $product)
                    @include('partials.product-card')
                @empty
                    @include('partials.empty-catalog')
                @endforelse
            </div>
            <a class="store-btn" href="{{ route('catalog') }}">Весь каталог</a>
        </section>
    @else
        <section class="workspace"><h1>GameVault</h1>@include('partials.empty-catalog')</section>
    @endif
@endsection
