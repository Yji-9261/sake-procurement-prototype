<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StoreMenu extends Model
{
    protected $fillable = ['store_id', 'note', 'revision'];

    public function items(): HasMany
    {
        return $this->hasMany(StoreMenuItem::class)->orderBy('sort_order');
    }
}
