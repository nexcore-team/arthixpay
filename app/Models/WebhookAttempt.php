<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One delivery attempt of a signed payment webhook to a merchant's URL.
 *
 * Attempts that fail are retried with exponential backoff (1, 2, 4, 8, 16 … minutes)
 * up to max_attempts. A successful delivery sets sent_at and status = "sent".
 */
class WebhookAttempt extends Model
{
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'attempt' => 'integer',
            'max_attempts' => 'integer',
            'http_status' => 'integer',
            'next_attempt_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /** How many seconds to wait before attempt N (exponential backoff, capped). */
    public static function backoffSeconds(int $attempt): int
    {
        // attempt 2 waits 60s, 3 → 120s, 4 → 240s, 5 → 480s …
        $step = max(0, $attempt - 2);
        return min((int) pow(2, $step) * 60, 3600); // cap at one hour
    }

    /** Has this attempt exhausted its retries? */
    public function isExhausted(): bool
    {
        return $this->attempt >= $this->max_attempts;
    }

    /** Scope: attempts still waiting to be (re)tried. */
    public function scopeDue(Builder $query): Builder
    {
        return $query->where('status', 'pending')
            ->where(fn ($q) => $q->whereNull('next_attempt_at')->orWhere('next_attempt_at', '<=', now()));
    }

    /** Scope: attempts that still have retries left. */
    public function scopeRetriable(Builder $query): Builder
    {
        return $query->where('status', 'pending')->whereColumn('attempt', '<', 'max_attempts');
    }
}
