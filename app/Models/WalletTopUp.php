<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WalletTopUp extends Model
{
    protected $fillable = ['business_id', 'reference', 'amount', 'qr_payload', 'status', 'provider_transaction_id', 'expires_at', 'paid_at'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'expires_at' => 'datetime', 'paid_at' => 'datetime', 'last_checked_at' => 'datetime'];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
