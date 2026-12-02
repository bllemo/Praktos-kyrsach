@extends('layout')
@section('title', 'Сброс пароля')
@section('style', 'sign_in')
@section('content')
<section class="container auth-container">
    <div class="modal">
        <h1 class="modal-h2">Новый пароль</h1>
        <form class="fields" method="post" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label>Email <input type="email" name="email" autocomplete="username" value="{{ old('email', is_string($email) ? $email : '') }}" maxlength="191" required></label>
            @include('auth.password-fields')
            <button class="submit-btn">Сохранить пароль</button>
        </form>
    </div>
</section>
@endsection
