<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaleTemplate extends Model
{
    protected $fillable = [
        'name',
        'note',
        'cart_items',
    ];

    protected $casts = [
        'cart_items' => 'array',
    ];
}
