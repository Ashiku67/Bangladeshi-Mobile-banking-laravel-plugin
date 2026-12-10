<?php

namespace Ashikul\BangladeshMfs\Models;

use Botble\Base\Models\BaseModel;

class MfsTransaction extends BaseModel
{
    protected $table = 'bd_mfs_transactions';

    protected $fillable = [
        'charge_id', 'order_reference', 'payment_method', 'mode', 'sender_number',
        'receiver_number', 'transaction_id', 'order_amount', 'fee_amount', 'payable_amount',
        'currency', 'status', 'screenshot_path', 'customer_note', 'admin_note',
        'request_payload', 'response_payload', 'verified_at', 'verified_by',
    ];

    protected $casts = [
        'request_payload' => 'array',
        'response_payload' => 'array',
        'verified_at' => 'datetime',
        'order_amount' => 'decimal:2',
        'fee_amount' => 'decimal:2',
        'payable_amount' => 'decimal:2',
    ];
}
