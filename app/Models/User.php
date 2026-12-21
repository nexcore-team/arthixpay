<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Every user has proved that they own their email address before the row is created.
 * "name" is the business name from the form, or the person's name when they use Google.
 */
class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['name', 'email', 'email_verified_at', 'password', 'google_id'];

    protected $hidden = ['password', 'remember_token', 'google_id', 'avatar'];

    /** Roles and what each one can change. Everyone in the team can look at everything. */
    public const ROLES = [
        'owner' => ['name' => 'Owner', 'text' => 'Full access. Cannot be removed.', 'areas' => ['*']],
        'admin' => ['name' => 'Admin', 'text' => 'Can change everything, including the team.', 'areas' => ['*']],
        'developer' => ['name' => 'Developer', 'text' => 'Can manage API credentials and gateways.', 'areas' => ['keys', 'gateways']],
        'viewer' => ['name' => 'Viewer', 'text' => 'Can see payments and reports.', 'areas' => []],
    ];

    public function mayManage(string $area): bool
    {
        $areas = self::ROLES[$this->role]['areas'] ?? [];

        return in_array('*', $areas, true) || in_array($area, $areas, true);
    }

    /** A ARTHIXPAY operator, listed in ARTHIXPAY_ADMIN_EMAILS, who can open the admin panel. */
    public function isPlatformAdmin(): bool
    {
        return in_array(strtolower((string) $this->email), config('arthixpay.admin_emails', []), true);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
