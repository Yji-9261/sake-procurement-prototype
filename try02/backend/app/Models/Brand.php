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
        'brewery_id',
        'name',
    ];

    public function brewery(): BelongsTo
    {
        return $this->belongsTo(Brewery::class);
    }

    public function flavors(): BelongsToMany
    {
        return $this->belongsToMany(Flavor::class, 'sw_brand_flavor', 'brand_id', 'flavor_tag_id');
    }

    public function sakes(): HasMany
    {
        return $this->hasMany(Sake::class, 'sw_brand_id');
    }
}
