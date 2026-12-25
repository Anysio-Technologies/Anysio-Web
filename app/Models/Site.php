<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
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

    /** Filters of the admin's list of websites. */
    public const STANDINGS = [
        'live' => 'Live', 'draft' => 'Not published', 'trial' => 'Free month', 'paid' => 'Paid', 'unpaid' => 'Payment needed',
    ];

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

    public function isOwnedBy(User $user): bool
    {
        return $this->user_id === $user->id;
    }

    /** Free month or paid period running. Without it the editor shows the payment pop-up and the public site is off. */
    public function isUsable(): bool
    {
        return (bool) $this->subscription?->grantsAccess();
    }

    /** Whether visitors may see it. A prepared website can be edited before its free month starts, but not shown. */
    public function canBeLive(): bool
    {
        return (bool) $this->subscription?->allowsLive();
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

    /** What system admins changed on this website, newest first. */
    public function adminActivities(): HasMany
    {
        return $this->hasMany(AdminActivity::class)->latest('id');
    }

    /** By website name or address, own domain, or the customer's name or email. */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        $like = '%'.addcslashes($term, '\\%_').'%';

        return $query->where(fn (Builder $q) => $q
            ->whereLike('name', $like)->orWhereLike('subdomain', $like)
            ->orWhereHas('domain', fn (Builder $q) => $q->whereLike('host', $like))
            ->orWhereHas('user', fn (Builder $q) => $q->whereLike('name', $like)->orWhereLike('email', $like)));
    }

    /** Where a website stands, see STANDINGS; the same rules as isPublished(), Subscription::grantsAccess() and allowsLive(). */
    public function scopeStanding(Builder $query, string $standing): Builder
    {
        return match ($standing) {
            'live' => $query->whereNotNull('published')->whereNotNull('subdomain')->whereHas('subscription', fn (Builder $q) => $q->allowingLive()),
            'draft' => $query->where(fn (Builder $q) => $q->whereNull('published')->orWhereNull('subdomain')),
            'trial' => $query->whereHas('subscription', fn (Builder $q) => $q->grantingAccess()->where('status', Subscription::STATUS_TRIALING)),
            'paid' => $query->whereHas('subscription', fn (Builder $q) => $q->grantingAccess()->where('status', Subscription::STATUS_ACTIVE)),
            'unpaid' => $query->whereDoesntHave('subscription', fn (Builder $q) => $q->grantingAccess()),
            default => $query,
        };
    }
}
