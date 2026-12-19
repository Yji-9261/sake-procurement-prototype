<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Store extends Model
{
    public const STOCK_LABELS = ['本店' => '１号店', '2号店' => '２号店', 'ストック' => 'ストック'];

    protected $fillable = [
        'name',
    ];

    public function bottles(): HasMany
    {
        return $this->hasMany(Bottle::class);
    }

    public function sakes(): BelongsToMany
    {
        return $this->BelongsToMany(Sake::class);
    }
}
