<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Bottle extends Model
{
    protected $fillable = [
        'sake_id',
        'store_id',
        'purchase_price',
        'purchased_on',
        'opened_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'purchased_on' => 'date',
            'opened_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function scopeInStock(Builder $query): Builder
    {
        return $query->whereNull($this->qualifyColumn('finished_at'));
    }

    public function scopeInStockByStore(Builder $query, ?int $storeId): Builder
    {
        return $query->inStock()
            ->when($storeId, function ($query) use ($storeId) {
                return $query->where('store_id', $storeId);
            });
    }

    public function sake(): BelongsTo
    {
        return $this->belongsTo(Sake::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
