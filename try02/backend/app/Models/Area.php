<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Area extends Model
{
    protected $table = 'sw_areas';

    public $incrementing = false;

    protected $fillable = [
        'id',
        'name',
    ];

    public function breweries(): HasMany
    {
        return $this->hasMany(Brewery::class);
    }
}
