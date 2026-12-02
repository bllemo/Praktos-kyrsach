@extends('layout')
@section('title', 'Личный кабинет')
@section('style', 'profile')
@section('content')
@php($account = auth()->user())
<div class="account-page">
    <div class="breadcrumbs"><a href="{{ route('home') }}">Главная</a> » Личный кабинет</div>
    <section class="profile-header">
        <div class="user-info">
            <img class="avatar" alt="Аватар" src="{{ $account->avatar ? route('avatar', $account) : asset('img/prof.svg') }}">
            <div class="user-details"><h1>{{ $account->name }}</h1><p>{{ $account->email }}</p><p>Участник с {{ $account->created_at->format('d.m.Y') }}</p></div>
        </div>
        <div class="profile-actions">
            <div class="user-stats">
                <div class="stat-box"><p class="stat-label">Заказов</p><p class="stat-value">{{ $orders->total() }}</p></div>
                <div class="stat-box"><p class="stat-label">Баллов</p><p class="stat-value">{{ $balance }}</p></div>
            </div>
            <form method="post" action="{{ route('logout') }}">@csrf <button class="store-btn">Выйти</button></form>
        </div>
    </section>
    <section class="account-settings">
        <h2>Настройки аккаунта</h2>
        <form class="settings-form fields" method="post" enctype="multipart/form-data" action="{{ route('profile.update') }}">
            @csrf
            <div class="form-row">
                <label>Имя и фамилия <input name="name" value="{{ old('name', $account->name) }}" maxlength="120" required></label>
                <label>Email <input type="email" name="email" value="{{ old('email', $account->email) }}" maxlength="191" required></label>
            </div>
            <div class="form-row">
                <label>Телефон <input type="tel" name="phone" value="{{ old('phone', $account->phone) }}" maxlength="30" required></label>
                <label>Город <input name="city" value="{{ old('city', $account->city) }}" maxlength="100"></label>
            </div>
            <label>Аватар <input type="file" name="avatar" accept="image/png,image/jpeg,image/webp"></label>
            <button class="save-btn">Сохранить</button>
        </form>
    </section>
    <section class="account-settings">
        <h2>Изменить пароль</h2>
        <form class="fields settings-form" method="post" action="{{ route('profile.password') }}">
            @csrf
            <label>Текущий пароль <input type="password" name="current_password" autocomplete="current-password" required></label>
            @include('auth.password-fields')
            <button class="save-btn">Изменить пароль</button>
        </form>
    </section>
    @if ($account->role === 'customer')
        <section class="order-history" id="orders">
            <h2>История заказов</h2>
            @forelse ($orders as $order)
                <article class="order-card">
                    <div class="order-header"><h3 class="order-id">Заказ №{{ $order->id }}</h3><span class="order-status">{{ \App\Models\Order::STATES[$order->status] }}</span></div>
                    <p class="order-date">{{ $order->created_at->format('d.m.Y H:i') }} · Демонстрационный заказ</p>
                    @include('partials.order')
                </article>
            @empty
                <p>Пока нет заказов. <a href="{{ route('catalog') }}">Открыть каталог</a></p>
            @endforelse
            @include('partials.pagination', ['paginator' => $orders])
        </section>
    @endif
</div>
@endsection
