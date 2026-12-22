<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GatewayConnection extends Model
{
    protected $fillable = ['channel', 'enabled', 'credentials', 'status', 'verify_note', 'verified_at', 'merchant_name', 'merchant_city', 'merchant_ref'];

    protected $hidden = ['credentials', 'session_state'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'credentials' => 'encrypted:array',
            'session_state' => 'encrypted:array',
            'verified_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function isVerified(): bool
    {
        return $this->status === 'verified';
    }

    /** Record the outcome of an automatic verification attempt. */
    public function recordVerification(string $status, string $note): void
    {
        $this->status = $status;
        $this->verify_note = $note;
        $this->verified_at = $status === 'verified' ? now() : null;
    }

    /** Save the public merchant profile reported by the provider, if anything new. */
    public function rememberMerchant(?string $name, ?string $city = null, ?string $ref = null): void
    {
        $changes = array_filter([
            'merchant_name' => $name ? mb_substr(trim($name), 0, 150) : null,
            'merchant_city' => $city ? mb_substr(trim($city), 0, 80) : null,
            'merchant_ref' => $ref !== null && $ref !== '' ? mb_substr((string) $ref, 0, 40) : null,
        ], fn ($v) => $v !== null && $v !== '');

        foreach ($changes as $key => $value) {
            if ($this->getAttribute($key) !== $value) {
                $this->setAttribute($key, $value);
            }
        }
    }
}
