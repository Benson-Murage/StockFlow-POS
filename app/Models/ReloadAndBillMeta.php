<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReloadAndBillMeta extends Model
{
    protected $fillable = [
        'sale_item_id',
        'transaction_type',
        'account_number',
        'commission',
        'additional_commission',
        'description',
    ];

    public function saleItem()
    {
        return $this->belongsTo(SaleItem::class, 'sale_item_id');
    }
}
