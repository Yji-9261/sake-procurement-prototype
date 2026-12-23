<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SwBrewery extends Model
{
    public $incrementing = false;

    protected $fillable = [
        'id',
        'sw_area_id',
        'name',
    ];

    public function area(): BelongsTo
    {
        return $this->belongsTo(SwArea::class, 'sw_area_id');
    }

    public function brands(): HasMany
    {
        return $this->hasMany(SwBrand::class, 'sw_brewery_id');
    }
}
