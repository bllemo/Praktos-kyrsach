@extends('layout')
@section('title', 'Управление заказами')
@section('content')
<section class="workspace">
    <h1>Управление заказами</h1>
    @include('staff.nav')
    @if (auth()->user()->role === 'admin')
        <p class="panel">Завершено {{ $totals->completed }} заказов · Сумма @include('partials.money', ['amount' => $totals->revenue])</p>
    @endif
    <details class="panel"><summary>Остатки с наименьшим количеством</summary>
        <ul class="order-lines">@foreach ($stocks as $product)<li>{{ $product->name }} · {{ $product->stock }} шт.</li>@endforeach</ul>
    </details>
    @forelse ($orders as $order)
        <article class="panel staff-order">
            <h2>Заказ №{{ $order->id }} · {{ \App\Models\Order::STATES[$order->status] }}</h2>
            <p>{{ $order->user->name }} · {{ $order->user->email }} · {{ $order->created_at->format('d.m.Y H:i') }}</p>
            @include('partials.order')
            @if (\App\Models\Order::TRANSITIONS[$order->status])
                <form class="fields" method="post" action="{{ route('staff.orders.status', $order) }}">
                    @csrf
                    <label>Новый статус <select name="status">
                        @foreach (\App\Models\Order::TRANSITIONS[$order->status] as $status)
                            <option value="{{ $status }}">{{ \App\Models\Order::STATES[$status] }}</option>
                        @endforeach
                    </select></label>
                    <button class="store-btn">Изменить статус</button>
                </form>
            @endif
            <details><summary>Написать покупателю</summary>
                <form method="post" action="{{ route('staff.orders.contact', $order) }}" class="fields">
                    @csrf
                    <label>Сообщение <textarea name="body" maxlength="2000" rows="3" required></textarea></label>
                    <button class="store-btn">Отправить email</button>
                </form>
            </details>
        </article>
    @empty
        <p>Заказов пока нет.</p>
    @endforelse
    @include('partials.pagination', ['paginator' => $orders])
</section>
@endsection
