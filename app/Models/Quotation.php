<?php

namespace App\Models;

use App\Traits\Userstamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Quotation extends Model
{
    use SoftDeletes;
    use Userstamps;

    protected $fillable = [
        'contact_id',
        'store_id',
        'invoice_number',
        'reference_id',
        'quotation_date',
        'expiry_date',
        'total_amount',
        'discount',
        'status',
        'note',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    public function contact()
    {
        return $this->belongsTo(Contact::class);
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function items()
    {
        return $this->hasMany(QuotationItem::class);
    }

    public function quotationItems()
    {
        return $this->hasMany(QuotationItem::class);
    }
}
