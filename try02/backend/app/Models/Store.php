<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Store extends Model
{
    public const STOCK_LABELS = ['本店' => '１号店', '2号店' => '２号店', 'ストック' => 'ストック'];

    protected $fillable = [
        'name', 'type',
    ];

    public function stocks(): HasMany
    {
        return $this->hasMany(SakeStore::class);
    }

    public function sakes(): BelongsToMany
    {
        return $this->belongsToMany(Sake::class, 'sake_stores', 'store_id', 'sake_brand_id')->withPivot('quantity');
    }
}
