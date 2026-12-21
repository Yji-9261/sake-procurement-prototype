<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Flavor extends Model
{
    protected $table = 'sw_flavor_tags';

    public $incrementing = false;

    protected $fillable = [
        'id',
        'tag',
    ];

    public function brands(): BelongsToMany
    {
        return $this->belongsToMany(Brand::class, 'sw_brand_flavor', 'sw_flavor_tag_id', 'sw_brand_id');
    }
}
