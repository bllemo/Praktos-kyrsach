@extends('layout')
@section('title', 'Вход')
@section('style', 'sign_in')
@section('content')
<section class="container auth-container">
    <div class="modal">
        <h1 class="modal-h2">Войдите в аккаунт</h1>
        <form class="fields" method="post" action="{{ route('login') }}">
            @csrf
            <label>Email или телефон <input id="login" name="login" autocomplete="username" value="{{ old('login') }}" required maxlength="191"></label>
            <label>Пароль <input id="password" name="password" type="password" autocomplete="current-password" required></label>
            <button class="submit-btn">Войти в аккаунт</button>
        </form>
        <p class="login-link"><a href="{{ route('password.request') }}">Забыли пароль?</a></p>
        <p class="login-link">Впервые у нас? <a href="{{ route('register') }}">Зарегистрироваться</a></p>
    </div>
</section>
@endsection
