<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentWebhookLog extends Model
{
    protected $table = 'payment_webhook_logs';

    public $timestamps = false;

    protected $fillable = [
        'gateway_order_id',
        'gateway_transaction_id',
        'event_status',
        'status_code',
        'signature_valid',
        'http_status',
        'note',
        'payload',
        'processed_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'signature_valid' => 'boolean',
            'payload' => 'array',
            'processed_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }
}
