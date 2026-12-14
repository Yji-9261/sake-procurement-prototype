<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sake extends Model
{
    protected $fillable = [
        'sw_brand_id',
        'no',
        'name',
        'capacity',
        'area_name',
        'brewery_name',
        'flavor',
        'my_glass_price',
        'market_glass_price',
        'glass_price',
        'go_price',
        'comment',
    ];

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class, 'sw_brand_id');
    }

    public function bottles(): HasMany
    {
        return $this->hasMany(Bottle::class);
    }
}
