<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SakeMenu extends Model
{
    protected $fillable = ['sw_brand_id', 'flavor', 'my_glass_price', 'market_glass_price', 'glass_price', 'go_price', 'comment'];

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class, 'sw_brand_id');
    }
}
