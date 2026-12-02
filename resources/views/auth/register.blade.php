@extends('layout')
@section('title', 'Регистрация')
@section('style', 'registration')
@section('content')
<section class="container auth-container">
    <div class="modal">
        <h1 class="modal-2">Присоединяйтесь к GameVault</h1>
        <form class="fields" method="post" action="{{ route('register') }}">
            @csrf
            <label>Имя и фамилия <input name="name" autocomplete="name" value="{{ old('name') }}" required maxlength="120"></label>
            <label>Email <input type="email" name="email" autocomplete="email" value="{{ old('email') }}" required maxlength="191"></label>
            <label>Телефон <input type="tel" name="phone" autocomplete="tel" placeholder="+7 999 123 45 67" value="{{ old('phone') }}" required maxlength="30"></label>
            @include('auth.password-fields')
            <label class="inline-field"><input type="checkbox" name="consent" value="1" required @checked(old('consent'))> Согласен на обработку данных для работы аккаунта</label>
            <button class="submit-btn">Создать аккаунт</button>
        </form>
        <p class="login-link">Уже есть аккаунт? <a href="{{ route('login') }}">Войти</a></p>
    </div>
</section>
@endsection
