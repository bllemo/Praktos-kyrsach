@extends('layout')
@section('title', 'Восстановление пароля')
@section('style', 'sign_in')
@section('content')
<section class="container auth-container">
    <div class="modal">
        <h1 class="modal-h2">Восстановление пароля</h1>
        <form class="fields" method="post" action="{{ route('password.email') }}">
            @csrf
            <label>Email <input type="email" name="email" autocomplete="email" value="{{ old('email') }}" maxlength="191" required></label>
            <button class="submit-btn">Отправить ссылку</button>
        </form>
        <p class="login-link"><a href="{{ route('login') }}">Назад ко входу</a></p>
    </div>
</section>
@endsection
