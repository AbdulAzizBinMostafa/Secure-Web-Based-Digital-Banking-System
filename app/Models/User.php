<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'otp_code',
        'otp_expires_at',
        'is_mfa_verified',
        'daily_transaction_limit',
        'role',
        'status',
        'panic_pin',
        'national_id',
        'phone_number',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'otp_code',
        'panic_pin',
        'national_id',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'otp_expires_at' => 'datetime',
        'password' => 'hashed',
        'national_id' => 'encrypted',
        'phone_number' => 'encrypted',
    ];

    public function account()
    {
        return $this->hasOne(Account::class);
    }

    public function beneficiaries()
    {
        return $this->hasMany(Beneficiary::class);
    }
}