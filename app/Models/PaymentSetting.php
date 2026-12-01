<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentSetting extends Model
{
    protected $fillable = [
        'bank',
        'account',
        'recipient',
        'instructions',
        'gateway_mode',
        'updated_by',
    ];

    /** Ambil pengaturan metode pembayaran aktif terbaru. */
    public static function current(): ?self
    {
        return static::query()->latest('id')->first();
    }
}
