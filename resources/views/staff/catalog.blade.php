@extends('layout')
@section('title', 'Управление играми')
@section('content')
<section class="workspace">
    <h1>Карточки игр</h1>
    @include('staff.nav')
    <div class="staff-grid">
        <div class="panel">
            <h2>{{ $selection->exists ? 'Редактировать игру' : 'Добавить игру' }}</h2>
            <form method="post" action="{{ route('staff.product', $selection->id) }}" class="fields">
                @csrf
                <label>Название <input name="name" value="{{ old('name', $selection->name) }}" maxlength="140" required></label>
                <label>Жанр <select name="category_id" required>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id', $selection->category_id) == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select></label>
                <label>Описание <textarea name="description" rows="4" maxlength="5000" required>{{ old('description', $selection->description) }}</textarea></label>
                <label>Издатель <input name="publisher" value="{{ old('publisher', $selection->publisher) }}" maxlength="100"></label>
                <label>Цена (₽) <input name="price_rubles" type="number" step=".01" min="1" max="1000000" value="{{ old('price_rubles', $selection->price === null ? '' : $selection->price / 100) }}" required></label>
                @foreach (['stock'=>['Остаток',0,1000000],'min_players'=>['Игроков от',1,100],'max_players'=>['Игроков до',1,100],'play_time'=>['Время (мин)',1,1440],'age'=>['Возраст',0,99],'difficulty'=>['Сложность',1,5]] as $field=>[$label,$min,$max])
                    <label>{{ $label }} <input name="{{ $field }}" type="number" value="{{ old($field, $selection->{$field} ?? $min) }}" min="{{ $min }}" max="{{ $max }}" required></label>
                @endforeach
                <label>Изображение
                    <select name="image" required>
                        @foreach (\App\Models\Product::COVERS as $path => $label)
                            <option value="{{ $path }}" @selected(old('image', $selection->cover()) === $path)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <input type="hidden" name="is_active" value="0">
                <label class="inline-field"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $selection->is_active ?? true))> Показывать в каталоге</label>
                <button class="store-btn">Сохранить карточку</button>
            </form>
            @if ($selection->exists)
                <p><a href="{{ route('staff.catalog') }}">Открыть форму новой игры</a></p>
                <details class="delete-card">
                    <summary>Удалить карточку</summary>
                    <p>Покупатели перестанут видеть карточку. Оформленные заказы сохранятся.</p>
                    <form method="post" action="{{ route('staff.product.delete', $selection) }}">
                        @csrf
                        @method('DELETE')
                        <button class="store-btn">Подтвердить удаление</button>
                    </form>
                </details>
            @endif
        </div>
        <div class="panel">
            <h2>Игры</h2>
            <ul class="order-lines">
                @foreach ($products as $product)
                    <li><a href="{{ route('staff.catalog', ['product' => $product->id]) }}">{{ $product->name }}</a> · {{ $product->stock }} шт. @if(!$product->is_active) · Скрыта @endif</li>
                @endforeach
            </ul>
            @include('partials.pagination', ['paginator' => $products])
            <form method="post" action="{{ route('staff.category') }}" class="fields">
                @csrf
                <label>Новый жанр <input name="name" maxlength="100" required></label>
                <button class="store-btn">Добавить жанр</button>
            </form>
        </div>
    </div>
</section>
@endsection
