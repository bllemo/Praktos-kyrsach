@extends('layout')
@section('title', 'Страница не найдена')
@section('content')
<section class="error-container">
    <h1 class="error-code">404</h1>
    <p class="error-message">Страница не найдена</p>
    <a class="store-btn" href="{{ route('home') }}">На главную</a>
</section>
@endsection
