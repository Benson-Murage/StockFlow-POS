<?php

namespace App\Models;

use App\Traits\Userstamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Cheque extends Model
{
    use SoftDeletes;
    use Userstamps;

    protected $fillable = [
        'cheque_number',
        'cheque_date',
        'name',
        'amount',
        'issued_date',
        'bank',
        'status',
        'remark',
        'direction',
        'store_id',
        'created_by',
    ];

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
