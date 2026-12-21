<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LedgerEntry extends Model
{
    protected $fillable = ['type', 'description', 'amount', 'balance_after', 'status', 'method', 'created_at'];

    /** Only completed entries change the balance. */
    public const STATUSES = ['completed', 'pending', 'failed'];

    /** How the money moved. Fees and plans are taken from the wallet itself. */
    public const METHODS = ['wallet' => 'Wallet balance', 'bank' => 'Bank transfer', 'fonepay' => 'Fonepay', 'dynamic_qr' => 'Fonebizz', 'esewa' => 'eSewa', 'khalti' => 'Khalti'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['amount' => 'integer', 'balance_after' => 'integer'];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
