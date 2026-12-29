<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentLink extends Model
{
    protected $fillable = [
        'business_id', 'code', 'title', 'description', 'amount_type', 'amount',
        'min_amount', 'max_amount', 'provider', 'max_uses', 'expires_at',
        'success_url', 'reference_prefix', 'prefill_name', 'prefill_phone',
        'prefill_email', 'collect_address', 'active',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'min_amount' => 'integer',
            'max_amount' => 'integer',
            'max_uses' => 'integer',
            'collect_address' => 'boolean',
            'active' => 'boolean',
            'expires_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo { return $this->belongsTo(Business::class); }
    public function transactions(): HasMany { return $this->hasMany(Transaction::class, 'payment_link_id'); }

    public function isAvailable(): bool
    {
        return $this->active
            && (! $this->expires_at || $this->expires_at->isFuture())
            && (! $this->max_uses || $this->transactions()->where('status', 'paid')->count() < $this->max_uses);
    }

    public function getPublicIdAttribute(): string
    {
        return $this->code;
    }

    public function getAllowCustomAmountAttribute(): bool
    {
        return in_array($this->amount_type, ['custom', 'customer', 'open'], true);
    }

    public function getMinimumAmountAttribute(): ?int
    {
        return $this->min_amount;
    }

    public function getMaximumAmountAttribute(): ?int
    {
        return $this->max_amount;
    }

    public function getRedirectUrlAttribute(): ?string
    {
        return $this->success_url;
    }

    public function getCollectCustomerAttribute(): bool
    {
        return true;
    }

    public function getMaxPaymentsAttribute(): ?int
    {
        return $this->max_uses;
    }

    public function getStatusAttribute(): string
    {
        return $this->active ? 'active' : 'disabled';
    }
}
