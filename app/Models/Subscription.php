<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Copy of a Hub subscription (product "web"), one per website. Hub decides; this copy only reads. */
class Subscription extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_TRIALING = 'trialing';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_CANCELLED = 'cancelled';

    /** Same rule as Hub: these statuses let the customer in until end_date. */
    public const ACCESS_STATUSES = [self::STATUS_TRIALING, self::STATUS_ACTIVE];

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'user_id', 'reference', 'label', 'status', 'plan_name', 'currency', 'price',
        'trial_ends_at', 'start_date', 'end_date', 'hub_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer', 'trial_ends_at' => 'date', 'start_date' => 'date', 'end_date' => 'date',
            'hub_updated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /** Checked here as well as on Hub, so access ends on the end date even before Hub's daily job runs. */
    public function grantsAccess(): bool
    {
        return in_array($this->status, self::ACCESS_STATUSES, true)
            && ($this->end_date === null || $this->end_date->isAfter(today()));
    }

    /** The same rule as grantsAccess(), for queries. */
    public function scopeGrantingAccess(Builder $query): Builder
    {
        return $query->whereIn('status', self::ACCESS_STATUSES)
            ->where(fn (Builder $q) => $q->whereNull('end_date')->orWhereDate('end_date', '>', today()));
    }

    public function isOnTrial(): bool
    {
        return $this->status === self::STATUS_TRIALING && $this->grantsAccess();
    }

    /** Prepared by Anysio and not handed over yet: a free month without an end date, until an admin starts it on Hub. */
    public function isWaitingToStart(): bool
    {
        return $this->status === self::STATUS_TRIALING && $this->end_date === null;
    }

    /** Lets visitors see the website: like grantsAccess(), but a free month has to be running. */
    public function allowsLive(): bool
    {
        return $this->grantsAccess() && ! $this->isWaitingToStart();
    }

    /** The same rule as allowsLive(), for queries. */
    public function scopeAllowingLive(Builder $query): Builder
    {
        return $query->grantingAccess()
            ->where(fn (Builder $q) => $q->where('status', '!=', self::STATUS_TRIALING)->orWhereNotNull('end_date'));
    }

    /** The invoice the customer should pay now: the oldest one still open. */
    public function openInvoice(): ?Invoice
    {
        return $this->invoices()->open()->oldest('issued_at')->oldest('id')->first();
    }
}
