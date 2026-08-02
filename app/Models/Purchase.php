<?php

namespace App\Models;

use App\Traits\Userstamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Purchase extends Model
{
    use HasFactory;
    use SoftDeletes;
    use Userstamps;

    protected $fillable = [
        'store_id',
        'contact_id',
        'purchase_date',
        'total_amount', // Net total (total after discount)
        'discount',
        'amount_paid',
        'payment_status',
        'status',
        'reference_no',
        'note',
        'profit_amount',
    ];

    public function transactions()
    {
        return $this->hasMany(PurchaseTransaction::class, 'purchase_id');
    }

    /**
     * Get the vendor (contact) for this purchase
     */
    public function vendor()
    {
        return $this->belongsTo(Contact::class, 'contact_id');
    }

    /**
     * Get the store for this purchase
     */
    public function store()
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    public function scopeDateFilter($query, $start_date, $end_date)
    {
        if (! empty($start_date) && ! empty($end_date)) {
            return $query->whereBetween('purchase_date', [$start_date, $end_date]);
        }

        return $query;
    }

    public function scopeForStore($query, $storeId)
    {
        if (! empty($storeId)) {
            return $query->where('store_id', $storeId);
        }

        return $query;
    }

    /**
     * Get all purchase items
     */
    public function items()
    {
        return $this->hasMany(PurchaseItem::class, 'purchase_id');
    }
}
