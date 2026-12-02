<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Promocode extends Model
{
    public $timestamps = false;

    protected $fillable = ['code', 'percent', 'valid_from', 'valid_until', 'is_active'];
}
