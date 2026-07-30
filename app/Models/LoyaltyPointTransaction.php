<?php

namespace App\Models;

use App\Traits\Userstamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LoyaltyPointTransaction extends Model
{
    use HasFactory;
    use SoftDeletes;
    use Userstamps;

    protected $fillable = [
        'contact_id',
        'type',
        'points',
        'reference_type',
        'reference_id',
        'notes',
        'value',
        'store_id',
        'created_by',
    ];

    protected $casts = [
        'value' => 'decimal:2',
    ];

    public function contact()
    {
        return $this->belongsTo(Contact::class);
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeEarns($query)
    {
        return $query->where('type', 'earn');
    }

    public function scopeRedeems($query)
    {
        return $query->where('type', 'redeem');
    }

    public function scopeAdjustments($query)
    {
        return $query->whereIn('type', ['adjust', 'bonus', 'penalty']);
    }
}
