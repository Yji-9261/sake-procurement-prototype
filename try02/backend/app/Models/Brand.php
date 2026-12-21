<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Brand extends Model
{
    protected $table = 'sw_brands';

    public $incrementing = false;

    protected $fillable = [
        'id',
        'sw_brewery_id',
        'name',
    ];

    public function brewery(): BelongsTo
    {
        return $this->belongsTo(Brewery::class, 'sw_brewery_id');
    }

    public function flavors(): BelongsToMany
    {
        return $this->belongsToMany(Flavor::class, 'sw_brand_flavor', 'sw_brand_id', 'sw_flavor_tag_id');
    }

    public function menus(): HasMany
    {
        return $this->hasMany(SakeMenu::class, 'sw_brand_id');
    }
}
