<?php

namespace App\Models;

use App\Support\SakeName;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class SakeBrand extends Model
{
    use SoftDeletes;

    protected $casts = ['stock' => 'integer'];

    protected $hidden = ['name_key'];

    public static function nameKey(string $name): string
    {
        return hash('sha256', SakeName::normalize($name));
    }

    public function setNameAttribute(string $name): void
    {
        $this->attributes['name'] = $name;
        $this->attributes['name_key'] = self::nameKey($name);
    }

    protected $fillable = [
        'number', 'name', 'area_name', 'brewery_name', 'sw_brand_id',
        'flavor', 'comment', 'food_pairing', 'market_glass_price', 'my_glass_price',
        'glass_price', 'go_price',
    ];

    protected $appends = ['image_path'];

    public function getImagePathAttribute(): ?string
    {
        return $this->front_label_path;
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(SwBrand::class, 'sw_brand_id');
    }

    public function menuItems(): HasMany
    {
        return $this->hasMany(StoreMenuItem::class, 'sake_brand_id');
    }

    protected static function booted(): void
    {
        // 手入力だけだったメニュー行を銘柄登録時に紐付ける。
        static::saved(function (SakeBrand $sake) {
            if ($sake->wasRecentlyCreated || $sake->wasChanged(['name_key', 'deleted_at'])) {
                StoreMenuItem::whereNull('sake_brand_id')->where('name_key', $sake->name_key)
                    ->update(['sake_brand_id' => $sake->id]);
            }
        });
    }

    public function scopeNameContains(Builder $query, ?string $keyword): Builder
    {
        $text = \Normalizer::normalize(trim($keyword ?? ''), \Normalizer::FORM_KC);
        if ($text === '') {
            return $query;
        }

        $pattern = '%'.strtr($text, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';

        return $query->whereRaw("sake_brands.name LIKE ? ESCAPE '!'", [$pattern]);
    }

    public function scopeWithMenuStatus(Builder $query, int $storeId): Builder
    {
        return $query->withExists(['menuItems as is_listed' => fn ($items) => $items->whereIn('store_menu_id', StoreMenu::select('id')->where('store_id', $storeId))]);
    }

    public function bottles(): HasMany
    {
        return $this->hasMany(SakePurchase::class, 'sake_brand_id');
    }

    public function latestBottle(): HasOne
    {
        return $this->hasOne(SakePurchase::class, 'sake_brand_id')->ofMany(['purchased_on' => 'max', 'id' => 'max']);
    }

    public function scopeSortArea(Builder $query, string $sort): Builder
    {
        /**
         * 注意: このメソッドは、MySQLのFIELD関数を使用しているため、他のデータベースでは動作保証しません
         */
        $areas = SwArea::ALL_AREA;
        if ($query->getConnection()->getDriverName() === 'sqlite') {
            $cases = implode(' ', array_map(fn ($i) => 'WHEN ? THEN '.($i + 1), array_keys($areas)));

            return $query->orderByRaw("CASE area_name $cases ELSE 0 END $sort", $areas);
        }
        $placeholders = implode(',', array_fill(0, count($areas), '?'));

        return $query->orderByRaw(
            "FIELD(area_name, {$placeholders}) {$sort}",
            $areas);
    }
}
