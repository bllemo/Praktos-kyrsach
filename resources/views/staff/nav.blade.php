<nav class="tool-nav" aria-label="Управление магазином">
    <a class="store-btn" href="{{ route('staff.orders') }}">Заказы и остатки</a>
    @if (auth()->user()->role === 'admin')
        <a class="store-btn" href="{{ route('staff.catalog') }}">Карточки игр</a>
        <a class="store-btn" href="{{ route('staff.controls') }}">Роли, промокоды и отзывы</a>
    @endif
</nav>
