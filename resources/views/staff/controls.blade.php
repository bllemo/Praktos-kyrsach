@extends('layout')
@section('title', 'Пользователи, промокоды и отзывы')
@section('content')
<section class="workspace">
    <h1>Пользователи, промокоды и отзывы</h1>
    @include('staff.nav')
    <h2>Роли</h2>
    @foreach ($accounts as $account)
        <article class="panel">
            <strong>{{ $account->name }}</strong> · {{ $account->email }}
            @if (!auth()->user()->is($account))
                <form method="post" action="{{ route('staff.role', $account) }}" class="fields">
                    @csrf
                    <label>Роль <select name="role">
                        @foreach (['customer'=>'Покупатель','manager'=>'Менеджер','admin'=>'Администратор'] as $role=>$label)
                            <option value="{{ $role }}" @selected($role === $account->role)>{{ $label }}</option>
                        @endforeach
                    </select></label>
                    <button class="store-btn">Сохранить роль</button>
                </form>
            @endif
        </article>
    @endforeach
    @include('partials.pagination', ['paginator' => $accounts])
    <h2>Промокоды</h2>
    @foreach ($promocodes->concat([new \App\Models\Promocode]) as $promo)
        <details class="panel">
            <summary>{{ $promo->code ?? 'Добавить промокод' }}</summary>
            <form method="post" action="{{ route('staff.promocode', $promo->id) }}" class="fields">
                @csrf
                <label>Код <input name="code" value="{{ $promo->code }}" maxlength="32" required></label>
                <label>Скидка (%) <input type="number" name="percent" value="{{ $promo->percent ?? 10 }}" min="1" max="100" required></label>
                <label>Начало действия <input type="date" name="valid_from" value="{{ $promo->valid_from }}"></label>
                <label>Окончание действия <input type="date" name="valid_until" value="{{ $promo->valid_until }}"></label>
                <input type="hidden" name="is_active" value="0">
                <label class="inline-field"><input type="checkbox" name="is_active" value="1" @checked($promo->is_active ?? true)> Активен</label>
                <button class="store-btn">Сохранить промокод</button>
            </form>
        </details>
    @endforeach
    <h2>Отзывы</h2>
    @forelse ($reviews as $review)
        <article class="panel">
            <strong>{{ $review->product->name }} · {{ $review->user->name }} · {{ $review->rating }}/5</strong>
            <p>{{ $review->body }}</p>
            <form method="post" action="{{ route('staff.review', $review) }}">
                @csrf
                <button class="store-btn" name="is_visible" value="{{ $review->is_visible ? 0 : 1 }}">{{ $review->is_visible ? 'Скрыть отзыв' : 'Показать отзыв' }}</button>
            </form>
        </article>
    @empty
        <p>Отзывов пока нет.</p>
    @endforelse
    @include('partials.pagination', ['paginator' => $reviews])
</section>
@endsection
