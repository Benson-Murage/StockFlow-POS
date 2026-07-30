<?php

namespace App\Models;

use App\Traits\Userstamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SalaryRecord extends Model
{
    use HasFactory;
    use SoftDeletes;
    use Userstamps;

    protected $fillable = [
        'employee_id',
        'salary_date',
        'basic_salary',
        'allowances',
        'deductions',
        'gross_salary',
        'net_salary',
        'salary_from',
        'created_by',
        'store_id',
        'remarks',
        'adjusts_balance',
    ];

    public function scopeStoreId($query, $storeId)
    {
        if ($storeId !== 'All' && $storeId !== 0) {
            return $query->where('store_id', $storeId);
        }

        return $query;
    }

    public function scopeDateFilter($query, $startDate, $endDate)
    {
        if (! empty($startDate) && ! empty($endDate)) {
            return $query->whereBetween('salary_date', [$startDate, $endDate]);
        }

        return $query;
    }

    /**
     * Get all adjustments for this salary record
     */
    public function adjustments()
    {
        return $this->hasMany(SalaryAdjustment::class);
    }

    /**
     * Get the employee that owns this salary record
     */
    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    /**
     * Get the store for this salary record
     */
    public function store()
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    /**
     * Get total adjustments amount
     */
    public function getTotalAdjustmentsAttribute()
    {
        return $this->adjustments()->sum('amount');
    }

    /**
     * Get adjusted net salary
     */
    public function getAdjustedNetSalaryAttribute()
    {
        $totalAdjustments = $this->adjustments()->get()->reduce(function ($carry, $adjustment) {
            return $carry + ($adjustment->type === 'deduction' || $adjustment->type === 'penalty' ? -$adjustment->amount : $adjustment->amount);
        }, 0);

        return $this->net_salary + $totalAdjustments;
    }
}
