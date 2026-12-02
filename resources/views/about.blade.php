@extends('layout')
@section('title', 'О нас')
@section('style', 'about')
@section('content')
<div class="about-page">
    <div class="breadcrumbs">
        <a href="{{ route('home') }}">Главная</a> >> <a href="{{ route('about') }}">О нас</a>
    </div>
    <h1>О нас</h1>
    <section class="about-content">
        <p><strong>GameVault</strong> — это ведущий интернет-магазин настольных игр, объединяющая любителей настольных развлечений от новичков до опытных игроков. У нас вы найдёте более 7000 уникальных товаров — от простых, ярких и весёлых игр для семейного вечера и дружеских вечеринок до глубоких стратегических симуляторов, сложных настолок с элементами кооперации и масштабных ролевых систем с обширными сюжетами и компонентами.</p>
    </section>
    <section class="stores-section">
        <h2>Наши магазины</h2>
        <div class="stores-container">
            <img src="{{ asset('img/map.png') }}" alt="Карта Кургана с меткой магазина" class="map-img">
            <div class="stores-info">
                <p><strong>GameVault</strong> имеет более 150 магазинов по всей России и странам СНГ. Зайдите в любой из них — поиграйте прямо в зале, получите совет от эксперта или просто найдите свою любимую игру.</p>
            </div>
        </div>
    </section>
</div>
@endsection
