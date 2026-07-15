<?php

namespace App\Models;

use App\Traits\Userstamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InventoryTransaction extends Model
{
    use SoftDeletes;
    use Userstamps;

    protected $fillable = [
        'store_id',
        'transaction_type',
        'reason',
        'transaction_date',
        'total',
        'created_by',
    ];

    public function items()
    {
        return $this->hasMany(InventoryTransactionItem::class);
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
