<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Copy of a Hub invoice. Amounts are in minor units (sen, cents) like Hub. */
class Invoice extends Model
{
    use HasFactory;

    public const STATUS_UNPAID = 'unpaid';

    public const STATUS_PARTIAL = 'partial';

    public const STATUS_PAID = 'paid';

    public const STATUS_VOID = 'void';

    public const OPEN_STATUSES = [self::STATUS_UNPAID, self::STATUS_PARTIAL];

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'user_id', 'subscription_id', 'invoice_no', 'description', 'currency', 'total_amount', 'amount_paid',
        'amount_balance', 'status', 'due_date', 'paid_at', 'issued_at', 'hub_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'integer', 'amount_paid' => 'integer', 'amount_balance' => 'integer',
            'due_date' => 'date', 'paid_at' => 'datetime', 'issued_at' => 'datetime', 'hub_updated_at' => 'datetime',
        ];
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', self::OPEN_STATUSES);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(InvoicePayment::class);
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(InvoicePayment::class)->latestOfMany();
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN_STATUSES, true);
    }

    public function awaitingReview(): bool
    {
        return $this->latestPayment?->status === InvoicePayment::STATUS_PENDING;
    }
}
