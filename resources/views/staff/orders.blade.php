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
            <h2>Заказ №{{ $order->id }} · {{ $orderLabels[$order->status] }}</h2>
            <p>{{ $order->user->name }} · {{ $order->user->email }} · {{ $order->created_at->format('d.m.Y H:i') }}</p>
            @include('partials.order')
            @if ($actions[$order->id]['options'])
                <form class="fields" method="post" action="{{ route('staff.orders.status', $order) }}">
                    @csrf
                    <label>Новый статус <select name="status">
                        @foreach ($actions[$order->id]['options'] as $status => $label)
                            <option value="{{ $status }}">{{ $label }}</option>
                        @endforeach
                    </select></label>
                    <button class="store-btn">Изменить статус</button>
                </form>
            @endif
            @if ($actions[$order->id]['canCancel'])
                <details>
                    <summary>Отменить заказ</summary>
                    <form method="post" action="{{ route('staff.orders.status', $order) }}" class="fields">
                        @csrf
                        <input type="hidden" name="status" value="cancelled">
                        <label>Причина отмены
                            <textarea name="cancellation_reason" maxlength="500" rows="3" required></textarea>
                        </label>
                        <button class="store-btn">Подтвердить отмену</button>
                    </form>
                </details>
            @endif
        </article>
    @empty
        <p>Заказов пока нет.</p>
    @endforelse
    @include('partials.pagination', ['paginator' => $orders])
</section>
@endsection
