<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Sale extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'invoice_number',
        'reference_id',
        'sale_type',
        'store_id',
        'contact_id',
        'sale_date',
        'total_amount',
        'discount',
        'amount_received',
        'profit_amount',
        'status',
        'payment_status',
        'note',
        'created_by',
        'deleted_by',
        'cart_snapshot',
        'sale_time',
        'total_charge_amount',
    ];

    protected static function boot()
    {
        parent::boot();

        static::created(function ($sale) {
            if (empty($sale->invoice_number)) {
                $callback = function () use ($sale) {
                    $store = Store::where('id', $sale->store_id)->lockForUpdate()->first();

                    if ($store) {
                        $sale_number = $store->current_sale_number + 1;
                        $year = $sale->sale_date instanceof \Carbon\Carbon
                            ? $sale->sale_date->year
                            : \Carbon\Carbon::parse($sale->sale_date)->year;
                        $padded_sale_id = str_pad($sale->id, 4, '0', STR_PAD_LEFT);
                        $sale->invoice_number = $year.'/'.$padded_sale_id.'/'.str_pad($sale_number, 4, '0', STR_PAD_LEFT);

                        $sale->save();

                        $store->current_sale_number = $sale_number;
                        $store->save();
                    }
                };

                if (DB::transactionLevel() > 0) {
                    $callback();
                } else {
                    DB::transaction($callback);
                }
            }
        });
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'sales_id');
    }

    public function saleItems()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function items()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function contact()
    {
        return $this->belongsTo(Contact::class);
    }

    public function mpesaPayments()
    {
        return $this->hasMany(MpesaPayment::class);
    }

    public function scopeStoreId($query, $storeId)
    {
        if ($storeId !== 'All' && $storeId !== 0) {
            return $query->where('store_id', $storeId);
        }

        return $query;
    }

    public function scopeDateFilter($query, $start_date, $end_date)
    {
        if (! empty($start_date) && ! empty($end_date)) {
            return $query->whereBetween('sales.sale_date', [$start_date, $end_date]);
        }

        return $query;
    }
}
