<?php

namespace App\Models;

use App\Models\WebhookAttempt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Business extends Model
{
    protected $fillable = [
        'code', 'name', 'description', 'plan', 'requested_plan', 'webhook_url', 'webhook_secret',
        'verification', 'verification_note', 'legal_name', 'business_type', 'registration_number',
        'pan_number', 'address', 'phone', 'documents', 'submitted_at', 'plan_renews_at', 'suspended_at', 'suspension_reason',
    ];

    protected $hidden = ['webhook_secret', 'documents'];

    protected $attributes = ['plan' => 'pay-as-you-go', 'verification' => 'none'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'webhook_secret' => 'encrypted',
            'documents' => 'array',
            'plan_renews_at' => 'datetime',
            'suspended_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    /** The person's business. New people join the team that invited them, or get a business of their own. */
    public static function forUser(User $user): self
    {
        return $user->business ?? DB::transaction(function () use ($user): self {
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($locked->business_id === null) {
                // The email address was confirmed at sign-up, so an invitation for it belongs to this person.
                $invitation = TeamInvitation::query()
                    ->where('email', $locked->email)
                    ->where('expires_at', '>', now())
                    ->latest('id')
                    ->first();

                $business = $invitation?->business ?? self::query()->create([
                    'name' => $locked->name,
                    'code' => self::newCode(),
                ]);

                $locked->forceFill(['business_id' => $business->id, 'role' => $invitation?->role ?? 'owner'])->save();
                $invitation?->delete();
            }

            $user->refresh();

            return $user->business;
        });
    }

    /** A free profile number such as "arthixpay-54245". It gets longer if most five-digit numbers are taken. */
    private static function newCode(): string
    {
        for ($try = 0; ; $try++) {
            $digits = 5 + intdiv($try, 20);
            $code = 'arthixpay-'.random_int(10 ** ($digits - 1), 10 ** $digits - 1);

            if (self::query()->where('code', $code)->doesntExist()) {
                return $code;
            }
        }
    }

    /**
     * Adds one line to the wallet ledger. Money in is positive, money out is negative. Amounts are in paisa.
     * A pending or failed line is listed but does not change the balance.
     */
    public function post(string $type, string $description, int $amount, string $status = 'completed', string $method = 'wallet'): LedgerEntry
    {
        return DB::transaction(function () use ($type, $description, $amount, $status, $method): LedgerEntry {
            self::query()->lockForUpdate()->findOrFail($this->id);
            $this->forgetBalance();

            $entry = $this->ledger()->create([
                'type' => $type,
                'description' => $description,
                'amount' => $amount,
                'balance_after' => $this->balance() + ($status === 'completed' ? $amount : 0),
                'status' => $status,
                'method' => $method,
            ]);
            $this->forgetBalance();

            return $entry;
        });
    }

    /** Suspended by a ARTHIXPAY admin: no sign-in, no API, no QRs. */
    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    /** Read once per request: the page layout and the page itself both ask for it. */
    private ?int $balanceNow = null;

    public function balance(): int
    {
        return $this->balanceNow ??= (int) $this->ledger()->latest('id')->value('balance_after');
    }

    /** Call after writing to the ledger, so the next balance() reads the new figure. */
    public function forgetBalance(): void
    {
        $this->balanceNow = null;
    }

    public function members(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function paymentLinks(): HasMany
    {
        return $this->hasMany(PaymentLink::class);
    }

    public function ledger(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    public function apiKeys(): HasMany
    {
        return $this->hasMany(ApiKey::class);
    }

    public function gateways(): HasMany
    {
        return $this->hasMany(GatewayConnection::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(TeamInvitation::class);
    }

    public function webhookAttempts(): HasMany
    {
        return $this->hasMany(WebhookAttempt::class);
    }
}
