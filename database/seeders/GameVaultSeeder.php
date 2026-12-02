<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Promocode;
use Illuminate\Database\Seeder;

class GameVaultSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['Зомбицид', 'Кооперативные', 'Объединитесь против орд зомби и выполните миссию.', 1799, 1, 6, 60, 14, 3, 'glim.png'],
            ['Монополия', 'Семейные', 'Покупайте недвижимость, собирайте ренту и ведите переговоры.', 2490, 2, 6, 90, 8, 2, null],
            ['Activity Original', 'Вечериночные', 'Объясняйте слова жестами, рисунками и описаниями.', 3190, 3, 16, 45, 12, 2, 'game.png'],
            ['Звёздные империи', 'Карточные', 'Соберите колоду кораблей и баз для космической дуэли.', 1490, 2, 2, 20, 12, 2, null],
            ['Каркассон', 'Семейные', 'Стройте средневековые города, дороги и монастыри.', 2590, 2, 5, 40, 7, 2, null],
            ['Азул', 'Абстрактные', 'Собирайте узор из плиток и набирайте очки за мозаики.', 3290, 2, 4, 45, 8, 2, null],
            ['Серп', 'Стратегические', 'Развивайте фракцию и соперничайте за ресурсы.', 5890, 1, 5, 115, 14, 4, null],
            ['Кодовые имена', 'Вечериночные', 'Отыщите агентов команды по однословным подсказкам.', 1790, 2, 8, 25, 10, 2, null],
            ['Пэчворк', 'Абстрактные', 'Выкладывайте лоскуты и составляйте одеяло.', 2190, 2, 2, 30, 8, 2, null],
            ['Пандемия', 'Кооперативные', 'Сыграйте командой специалистов и остановите эпидемии.', 3590, 2, 4, 50, 10, 3, null],
            ['Мачи Коро', 'Карточные', 'Развивайте город и возводите достопримечательности.', 2090, 2, 4, 30, 7, 2, null],
            ['Колонизаторы', 'Стратегические', 'Торгуйте ресурсами и стройте поселения на острове.', 4290, 3, 4, 75, 10, 3, null],
        ];

        foreach ($items as [$name, $genre, $description, $price, $min, $max, $time, $age, $difficulty, $image]) {
            $category = Category::firstOrCreate(['name' => $genre]);
            Product::withTrashed()->firstOrCreate(['name' => $name], [
                'category_id' => $category->id, 'description' => $description, 'price' => $price * 100,
                'stock' => 12, 'min_players' => $min, 'max_players' => $max, 'play_time' => $time,
                'age' => $age, 'difficulty' => $difficulty,
                'image' => $image === 'glim.png' ? 'img/games-imgs/glim.png' : 'img/games-imgs/slider.png',
            ]);
        }

        Promocode::firstOrCreate(['code' => 'GAME10'], ['percent' => 10]);
    }
}
