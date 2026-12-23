<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Store extends Model
{
    public const MAIN_STORE_ID = 1;

    protected $fillable = ['name'];

    public static function shopLabels(): array
    {
        return self::orderBy('id')->pluck('name', 'id')->all();
    }
}
