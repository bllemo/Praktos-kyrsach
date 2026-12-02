<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · GameVault</title>
    <link rel="stylesheet" href="{{ asset('assets/main.css') }}">
    @hasSection('style')
        <link rel="stylesheet" href="{{ asset('assets/'.trim($__env->yieldContent('style')).'.css') }}">
    @endif
    <link rel="stylesheet" href="{{ asset('assets/store.css') }}">
    @stack('scripts')
</head>
<body>
<header class="header">
    <div class="header-container">
        <a href="{{ route('home') }}" class="header-logo">GameVault</a>
        <a href="{{ route('catalog') }}" class="menu-toggle" aria-label="Каталог">
            <img src="{{ asset('img/burger.svg') }}" alt="">
        </a>
        <form class="search-box" method="get" action="{{ route('catalog') }}">
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="Поиск" aria-label="Поиск игр">
            <button type="submit" aria-label="Найти"><img src="{{ asset('img/search.svg') }}" class="search-icon" alt=""></button>
        </form>
        <nav class="header-icons" aria-label="Меню">
            @if (in_array(auth()->user()?->role, ['admin', 'manager'], true))
                <a class="staff-link" href="{{ route('staff.orders') }}">Управление</a>
            @endif
            <a href="{{ route('profile') }}"><img src="{{ asset('img/prof.svg') }}" class="a-icon" alt="Личный кабинет"></a>
            <a href="{{ route('cart') }}"><img src="{{ asset('img/cart.svg') }}" class="h-icon" alt="Корзина"></a>
            @if (!auth()->check() || auth()->user()->role === 'customer')
                <a href="{{ route('favorites') }}"><img src="{{ asset('img/heart.svg') }}" class="h-icon" alt="Избранное"></a>
            @endif
        </nav>
    </div>
</header>
<main>
    @if (session('status'))
        <p class="notice" role="status">{{ session('status') }}</p>
    @endif
    @if (($errors ?? null)?->any())
        <ul class="notice error-notice" role="alert">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    @endif
    @yield('content')
</main>
@include('partials.footer')
</body>
</html>
