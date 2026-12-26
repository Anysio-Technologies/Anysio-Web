<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A customer's own domain for their website. It answers on the host and on its www. (or bare) twin. */
class SiteDomain extends Model
{
    use HasUlids;

    public const TXT_PREFIX = '_anysio';

    public const TXT_VALUE_PREFIX = 'anysio-site-verification=';

    protected $fillable = ['host', 'verification_token'];

    protected $hidden = ['verification_token'];

    protected function casts(): array
    {
        return ['verified_at' => 'datetime', 'ready_at' => 'datetime', 'last_checked_at' => 'datetime'];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    /** It opens over HTTPS, so it can be the website's address. */
    public function isReady(): bool
    {
        return $this->isVerified() && $this->ready_at !== null;
    }

    /** The domain without "www.", where the TXT record lives. */
    public function apex(): string
    {
        return str_starts_with($this->host, 'www.') ? substr($this->host, 4) : $this->host;
    }

    /** The other spelling visitors may type: www.example.com for example.com, and the other way round. */
    public function twin(): string
    {
        return str_starts_with($this->host, 'www.') ? substr($this->host, 4) : 'www.'.$this->host;
    }

    public function txtName(): string
    {
        return self::TXT_PREFIX.'.'.$this->apex();
    }

    public function txtValue(): string
    {
        return self::TXT_VALUE_PREFIX.$this->verification_token;
    }

    public function url(): string
    {
        return 'https://'.$this->host;
    }

    /** Verified domains answering for this request host (either spelling). */
    public function scopeServing(Builder $query, string $host): Builder
    {
        $host = strtolower($host);
        $twin = str_starts_with($host, 'www.') ? substr($host, 4) : 'www.'.$host;

        return $query->whereNotNull('verified_at')->whereIn('host', [$host, $twin]);
    }
}
