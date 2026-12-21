<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Bottle extends Model
{
    protected $table = 'sake_purchases';

    public $timestamps = false;

    protected $fillable = ['volume_ml', 'retail_price', 'purchased_on'];

    public function servingPrice(int $ml): ?int
    {
        if ($this->retail_price === null || ! $this->volume_ml) {
            return null;
        }

        return intdiv($this->retail_price * $ml + $this->volume_ml - 1, $this->volume_ml);
    }

    protected function casts(): array
    {
        return [
            'purchased_on' => 'date',
        ];
    }

    public function sake(): BelongsTo
    {
        return $this->belongsTo(Sake::class, 'sake_brand_id');
    }
}
