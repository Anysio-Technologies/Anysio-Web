<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/** An Anysio account (kept on Hub) that has signed in to Anysio Web. No password is stored here. */
class User extends Authenticatable
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    protected $fillable = ['hub_user_id', 'name', 'email', 'country', 'status', 'email_verified_at', 'is_platform_admin', 'hub_updated_at'];

    protected $hidden = ['remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'is_platform_admin' => 'boolean', 'hub_updated_at' => 'datetime'];
    }

    public function sites(): HasMany
    {
        return $this->hasMany(Site::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /** Remember-me is not used: sign-in always goes through Hub. */
    public function getAuthPassword(): string
    {
        return '';
    }
}
