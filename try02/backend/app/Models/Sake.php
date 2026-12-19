<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Sake extends Model
{
    public const MAX_NO = 999;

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

    public function stores(): BelongsToMany
    {
        return $this->BelongsToMany(Store::class);
    }

    public function latestBottle(): HasOne
    {
        return $this->hasOne(Bottle::class)->ofMany(['purchased_on' => 'max', 'purchase_price' => 'max']);
    }

    public function scopeSortArea(Builder $query, string $sort): Builder
    {
        /**
         * 注意: このメソッドは、MySQLのFIELD関数を使用しているため、他のデータベースでは動作保証しません
         */
        $areas = Area::ALL_AREA;
        $placeholders = implode(',', array_fill(0, count($areas), '?'));

        return $query->orderByRaw(
            "FIELD(area_name, {$placeholders}) {$sort}",
            $areas);
    }
}
