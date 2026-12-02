@extends('layout')
@section('title', 'Избранное')
@section('style', 'favorite')
@section('content')
<section class="workspace favorite-page">
    <div class="breadcrumbs"><a href="{{ route('home') }}">Главная</a> » Избранное</div>
    <h1>Избранное</h1>
    <div class="games-grid">
        @forelse ($products as $product)
            @include('partials.product-card')
        @empty
            <p>Пока нет избранных игр. <a href="{{ route('catalog') }}">Открыть каталог</a></p>
        @endforelse
    </div>
    @include('partials.pagination', ['paginator' => $products])
</section>
@endsection
