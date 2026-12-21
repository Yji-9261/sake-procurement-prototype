<?php

namespace App\Models;

use App\Support\SakeName;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Sake extends Model
{
    use SoftDeletes;

    protected $table = 'sake_brands';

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

    protected $fillable = ['number', 'name', 'area_name', 'brewery_name', 'image_path'];

    public function menu(): HasOne
    {
        return $this->hasOne(SakeMenu::class, 'sake_brand_id');
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(SakeStore::class, 'sake_brand_id');
    }

    public function scopeWithStock(Builder $query, ?int $storeId = null): Builder
    {
        return $query->addSelect(['stock' => SakeStore::selectRaw('COALESCE(SUM(quantity), 0)')
            ->whereColumn('sake_brand_id', 'sake_brands.id')
            ->when($storeId, fn ($q) => $q->where('store_id', $storeId))]);
    }

    public function bottles(): HasMany
    {
        return $this->hasMany(Bottle::class, 'sake_brand_id');
    }

    public function stores(): BelongsToMany
    {
        return $this->belongsToMany(Store::class, 'sake_stores', 'sake_brand_id', 'store_id')->withPivot('quantity');
    }

    public function latestBottle(): HasOne
    {
        return $this->hasOne(Bottle::class, 'sake_brand_id')->ofMany(['purchased_on' => 'max', 'id' => 'max']);
    }

    public function scopeSortArea(Builder $query, string $sort): Builder
    {
        /**
         * 注意: このメソッドは、MySQLのFIELD関数を使用しているため、他のデータベースでは動作保証しません
         */
        $areas = Area::ALL_AREA;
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
