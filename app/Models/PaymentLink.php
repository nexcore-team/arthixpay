<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A shareable payment page (/l/{code}) that collects a fixed or customer-entered
 * amount through a normal Fonepay dynamic QR checkout.
 */
class PaymentLink extends Model
{
    protected $fillable = [
        'business_id', 'code', 'title', 'description', 'amount_type', 'amount', 'min_amount', 'max_amount',
        'provider', 'max_uses', 'expires_at', 'success_url', 'reference_prefix',
        'prefill_name', 'prefill_phone', 'prefill_email', 'collect_address', 'active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'min_amount' => 'integer',
            'max_amount' => 'integer',
            'max_uses' => 'integer',
            'expires_at' => 'datetime',
            'collect_address' => 'boolean',
            'active' => 'boolean',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /** Successful payments for this link. Uses the eager-loaded count when available. */
    public function paidCount(): int
    {
        return (int) ($this->paid_count ?? $this->transactions()->where('status', 'paid')->count());
    }

    /** active | inactive | expired | exhausted */
    public function status(): string
    {
        if ($this->max_uses !== null && $this->paidCount() >= (int) $this->max_uses) {
            return 'exhausted';
        }
        if ($this->expires_at !== null && $this->expires_at->isPast()) {
            return 'expired';
        }
        if (! $this->active) {
            return 'inactive';
        }

        return 'active';
    }

    public function publicUrl(): string
    {
        return url('/l/'.$this->code);
    }

    /** Rs 1250.00 stored as paisa becomes "1250.00" for number inputs. */
    public function amountRupees(): ?string
    {
        return $this->amount === null ? null : number_format($this->amount / 100, 2, '.', '');
    }
}
