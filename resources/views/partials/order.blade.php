<ul class="order-lines">
    @foreach ($order->items as $item)
        <li>{{ $item->product_name }} × {{ $item->quantity }} · @include('partials.money', ['amount' => $item->unit_price * $item->quantity])</li>
    @endforeach
</ul>
<p>Получение · {{ $deliveryMethods[$order->delivery_method] }} @if($order->delivery_address) · {{ $order->delivery_address }} @endif</p>
<p>Списано {{ $order->points_used }} баллов · Начислено {{ $order->points_earned }}</p>
<p><strong>Итого @include('partials.money', ['amount' => $order->total])</strong></p>
@if ($order->status === 'cancelled' && $order->cancellation_reason)
    <p><strong>Причина отмены:</strong> {{ $order->cancellation_reason }}</p>
@endif
