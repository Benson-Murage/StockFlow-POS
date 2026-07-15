<?php

namespace App\Models;

use App\Traits\Userstamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InventoryItem extends Model
{
    use SoftDeletes;
    use Userstamps;

    protected $fillable = [
        'name',
        'batch_number',
        'unit_type',
        'alert_quantity',
        'cost',
        'created_by',
    ];

    public function stores()
    {
        return $this->hasMany(InventoryItemStore::class);
    }

    public function transactions()
    {
        return $this->hasMany(InventoryTransactionItem::class, 'inventory_item_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
