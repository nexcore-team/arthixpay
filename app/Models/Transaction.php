<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    protected $fillable = ['payment_link_id', 'reference', 'order_id', 'remarks', 'customer', 'customer_phone',
        'customer_email', 'customer_address', 'channel', 'mode', 'amount', 'status',
        'qr_text', 'return_url', 'idempotency_key', 'fonepay_txn_id', 'fonepay_ref',
        'last_check_at', 'paid_at', 'webhook_sent_at', 'created_at'];

    /** Allowed remarks: letters and numbers only, at most 25. Fonepay rejects spaces and symbols. */
    public const REMARKS_RULE = ['nullable', 'string', 'max:25', 'regex:/^[A-Za-z0-9]+$/'];

    public const STATUSES = ['paid', 'pending', 'review', 'failed', 'expired'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'last_check_at' => 'datetime',
            'paid_at' => 'datetime',
            'fee_charged_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function paymentLink(): BelongsTo
    {
        return $this->belongsTo(PaymentLink::class);
    }
}
