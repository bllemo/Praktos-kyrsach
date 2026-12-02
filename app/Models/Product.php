<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    public const COVERS = [
        'img/games-imgs/glim.png' => 'glim.png',
        'img/games-imgs/slider.png' => 'slider.png',
    ];

    protected $fillable = [
        'category_id', 'name', 'description', 'publisher', 'price', 'stock',
        'min_players', 'max_players', 'play_time', 'age', 'difficulty', 'image', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function cover(): string
    {
        if (isset(self::COVERS[$this->image])) {
            return $this->image;
        }

        return array_keys(self::COVERS)[(int) $this->id % count(self::COVERS)];
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class)->where('is_visible', true);
    }
}
