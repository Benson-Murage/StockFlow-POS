<?php

namespace App\Models;

use App\Traits\Userstamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuantityAdjustment extends Model
{
    use HasFactory;
    use Userstamps;

    protected $fillable = [
        'batch_id',
        'previous_quantity',
        'adjusted_quantity',
        'reason',
        'created_by',
        'stock_id',
    ];

    public function batch()
    {
        return $this->belongsTo(ProductBatch::class, 'batch_id');
    }

    public function stock()
    {
        return $this->belongsTo(ProductStock::class, 'stock_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
