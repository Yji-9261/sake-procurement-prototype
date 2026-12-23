<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreMenuItem extends Model
{
    public $timestamps = false;

    protected $casts = ['glass_price' => 'string', 'go_price' => 'string'];
}
