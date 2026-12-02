@extends('layout')
@section('title', 'Каталог')
@section('style', 'catalog')
@section('content')
<div class="catalog-page">
    <div class="breadcrumbs"><a href="{{ route('home') }}">Главная</a> » Каталог</div>
    <h1>Каталог настольных игр</h1>
    <div class="catalog-container">
        <form class="filters-sidebar fields" method="get" action="{{ route('catalog') }}">
            <h2>Фильтры</h2>
            <label>Поиск <input type="search" name="q" maxlength="100" value="{{ $filters['q'] ?? '' }}"></label>
            <label>Жанр
                <select name="category"><option value="">Все жанры</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected(($filters['category'] ?? null) == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </label>
            <label>Количество игроков <input type="number" name="players" min="1" max="100" value="{{ $filters['players'] ?? '' }}"></label>
            <label>Время партии до (мин) <input type="number" name="time" min="1" max="1440" value="{{ $filters['time'] ?? '' }}"></label>
            <label>Возраст игрока <input type="number" name="age" min="0" max="99" value="{{ $filters['age'] ?? '' }}"></label>
            <label>Цена от (₽) <input type="number" name="price_from" min="0" max="1000000" value="{{ $filters['price_from'] ?? '' }}"></label>
            <label>Цена до (₽) <input type="number" name="price_to" min="0" max="1000000" value="{{ $filters['price_to'] ?? '' }}"></label>
            <label>Сортировка
                <select name="sort">
                    @foreach (['new'=>'Сначала новые','price_up'=>'По возрастанию цены','price_down'=>'По убыванию цены','name'=>'По названию','rating'=>'По рейтингу'] as $key=>$name)
                        <option value="{{ $key }}" @selected(($filters['sort'] ?? 'new') === $key)>{{ $name }}</option>
                    @endforeach
                </select>
            </label>
            <button class="store-btn">Применить</button>
            <a href="{{ route('catalog') }}">Сбросить фильтры</a>
        </form>
        <section class="catalog-content" aria-label="Игры">
            <div class="games-grid">
                @forelse ($products as $product)
                    @include('partials.product-card')
                @empty
                    @include('partials.empty-catalog')
                @endforelse
            </div>
            @include('partials.pagination', ['paginator' => $products])
        </section>
    </div>
</div>
@endsection
