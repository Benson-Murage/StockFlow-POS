<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Rappasoft\LaravelAuthenticationLog\Traits\AuthenticationLoggable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use AuthenticationLoggable, HasApiTokens, HasFactory, HasRoles, Notifiable;
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'user_name',
        'user_role',
        'is_active',
        'store_id',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_confirmed_at',
        'supervisor_settings',
        'session_revoked_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'supervisor_settings' => 'array',
        ];
    }

    const ROLE_ADMIN = 'admin';

    const ROLE_USER = 'user';

    /**
     * Get the store for this user
     */
    public function store()
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    /**
     * Get sales created by this user
     */
    public function createdSales()
    {
        return $this->hasMany(Sale::class, 'created_by');
    }

    /**
     * Get purchase transactions created by this user
     */
    public function createdPurchaseTransactions()
    {
        return $this->hasMany(PurchaseTransaction::class, 'created_by');
    }

    /**
     * Get cash logs created by this user
     */
    public function cashLogs()
    {
        return $this->hasMany(CashLog::class, 'created_by');
    }
}
