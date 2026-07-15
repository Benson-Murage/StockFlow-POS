<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryItemStore extends Model
{
    protected $fillable = [
        'inventory_item_id',
        'store_id',
        'quantity',
    ];

    public function item()
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
    }
}
