<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentLink extends Model
{
    protected $fillable = ['public_id', 'title', 'description', 'amount', 'allow_custom_amount', 'minimum_amount', 'maximum_amount', 'status', 'expires_at', 'redirect_url', 'collect_customer', 'max_payments', 'created_by'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'minimum_amount' => 'integer', 'maximum_amount' => 'integer', 'allow_custom_amount' => 'boolean', 'collect_customer' => 'boolean', 'expires_at' => 'datetime'];
    }

    public function business(): BelongsTo { return $this->belongsTo(Business::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function transactions(): HasMany { return $this->hasMany(Transaction::class, 'payment_link_id'); }

    public function isAvailable(): bool
    {
        return $this->status === 'active'
            && (! $this->expires_at || $this->expires_at->isFuture())
            && (! $this->max_payments || $this->transactions()->where(function ($query) {
                $query->where('status', 'paid')->orWhere(function ($pending) {
                    $pending->where('status', 'pending')->where('created_at', '>', now()->subMinutes((int) config('arthixpay.fonepay.qr_timeout_minutes', 10)));
                });
            })->count() < $this->max_payments);
    }
}
