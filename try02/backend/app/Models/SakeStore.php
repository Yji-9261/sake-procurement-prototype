<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SakeStore extends Model
{
    public const CREATED_AT = null;

    protected $fillable = ['store_id', 'quantity'];
}
