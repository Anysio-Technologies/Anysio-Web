<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A customer's website. The editor changes the name and `page` (the draft: look, business details and
 * sections, see Builder\PageSchema); publishing copies them to `published`, which is what visitors see.
 * `content` and `theme` hold what websites saved before the page builder; Builder\SitePages reads them.
 *
 * @property array<string, mixed>|null $page
 * @property array<string, mixed>|null $content
 * @property array{primary?: string, accent?: string}|null $theme
 * @property array{name: string, template: string, page?: array<string, mixed>, content?: array<string, mixed>, theme?: array<string, string>}|null $published
 */
class Site extends Model
{
    use HasFactory, HasUlids, SoftDeletes;

    protected $fillable = ['name', 'template', 'subdomain', 'page', 'google_verification'];

    protected function casts(): array
    {
        return ['page' => 'array', 'content' => 'array', 'theme' => 'array', 'published' => 'array', 'published_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class);
    }

    /** Free month or paid period running. Without it the editor shows the payment pop-up and the public site is off. */
    public function isUsable(): bool
    {
        return (bool) $this->subscription?->grantsAccess();
    }

    public function isPublished(): bool
    {
        return $this->published !== null && $this->subdomain !== null;
    }

    public function media(): HasMany
    {
        return $this->hasMany(SiteMedia::class);
    }

    public function domain(): HasOne
    {
        return $this->hasOne(SiteDomain::class);
    }

    /** Where visitors and Google should find it: the customer's own domain once verified, else <name>.anysio.com. */
    public function publicUrl(): ?string
    {
        $domain = $this->domain;

        return $domain?->isVerified() ? $domain->url() : $this->subdomainUrl();
    }

    /** Host names visitors can open: <name>.anysio.com and the own domain once verified. @return list<string> */
    public function publicHosts(): array
    {
        return array_values(array_filter([
            $this->subdomain ? $this->subdomain.'.'.config('sites.public_domain') : null,
            $this->domain?->isVerified() ? $this->domain->host : null,
        ]));
    }

    public function subdomainUrl(): ?string
    {
        return $this->subdomain ? str_replace('{name}', $this->subdomain, config('sites.public_url')) : null;
    }
}
