<?php

namespace App\Providers;

use App\Models\Site;
use App\Services\Sites\Builder\DesignPreset;
use App\Services\Sites\Builder\SitePages;
use App\Services\Sites\CpanelAddresses;
use App\Services\Sites\IconSet;
use App\Services\Sites\Prepared\PreparedCustomerCatalog;
use App\Services\Sites\Prepared\PreparedPictures;
use App\Services\Sites\SiteRenderer;
use App\Services\Sites\TemplateCatalog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TemplateCatalog::class, fn () => new TemplateCatalog(config('sites.templates_path')));
        $this->app->singleton(PreparedCustomerCatalog::class, fn () => new PreparedCustomerCatalog(config('sites.customers_path')));
        $this->app->when(PreparedPictures::class)->needs('$root')->giveConfig('sites.customers_pictures_path');
        $this->app->bind(CpanelAddresses::class, fn () => new CpanelAddresses(config('sites.public_domain'), config('sites.cpanel.document_root')));
        $this->app->singleton(IconSet::class, fn () => new IconSet(config('sites.partials_path').'/icons.php'));
        $this->app->singleton(SiteRenderer::class, fn ($app) => new SiteRenderer(
            $app->make(TemplateCatalog::class), config('sites.partials_path'), config('sites.sites_path'),
            $app->make(SitePages::class), $app->make(DesignPreset::class),
            config('sites.product_url'), config('sites.show_ad'),
        ));
    }

    public function boot(): void
    {
        // {site} in the portal only finds the signed-in person's own websites: anyone else's id gives 404.
        // A system admin finds every website; SitePolicy decides what they may do with it.
        Route::bind('site', function (string $value) {
            $user = Auth::user();
            abort_unless($user, 404);

            return ($user->is_platform_admin ? Site::query() : $user->sites())->whereKey($value)->firstOrFail();
        });
    }
}
