<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SwBrand extends Model
{
    public $incrementing = false;

    protected $fillable = [
        'id',
        'sw_brewery_id',
        'name',
    ];

    public function brewery(): BelongsTo
    {
        return $this->belongsTo(SwBrewery::class, 'sw_brewery_id');
    }

    public function flavors(): BelongsToMany
    {
        return $this->belongsToMany(SwFlavorTag::class, 'sw_brand_flavor', 'sw_brand_id', 'sw_flavor_tag_id');
    }

    public function sakes(): HasMany
    {
        return $this->hasMany(SakeBrand::class, 'sw_brand_id');
    }
}
