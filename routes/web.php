<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\HubLoginController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\SiteDomainController;
use App\Http\Controllers\SiteMediaController;
use App\Http\Controllers\WebsiteController;
use Illuminate\Support\Facades\Route;

/*
 * The Anysio Web portal (designer), on its own host (APP_URL, e.g. web.anysio.com).
 * Published websites (<name>.anysio.com) are in routes/sites.php, with no session at all.
 */
Route::domain(config('app.portal_host'))->group(function () {
    Route::get('login', [HubLoginController::class, 'show'])->middleware('guest')->name('login');
    Route::get('auth/hub/redirect', [HubLoginController::class, 'redirect'])->name('hub.redirect');
    Route::get('auth/hub/callback', [HubLoginController::class, 'callback'])->middleware('throttle:20,1')->name('hub.callback');
    Route::get('demo/{template}', DemoController::class)->name('demo');

    Route::middleware(['auth', 'account.active'])->group(function () {
        Route::post('logout', [HubLoginController::class, 'logout'])->name('logout');

        Route::get('/', [WebsiteController::class, 'home'])->name('home');
        Route::get('websites/add', [WebsiteController::class, 'create'])->name('websites.create');
        Route::post('websites', [WebsiteController::class, 'store'])->middleware('throttle:10,1')->name('websites.store');

        // Changes a system admin makes on a customer's website are recorded.
        Route::middleware('admin.activity')->group(function () {
            Route::get('sites/{site}/design', [SiteController::class, 'design'])->name('sites.design');
            Route::put('sites/{site}/design', [SiteController::class, 'updateDesign'])->name('sites.design.update');
            Route::get('sites/{site}/edit', [SiteController::class, 'edit'])->name('sites.edit');
            Route::put('sites/{site}/content', [SiteController::class, 'updateContent'])->name('sites.content.update');
            Route::put('sites/{site}/address', [SiteController::class, 'updateAddress'])->name('sites.address.update');
            Route::post('sites/{site}/publish', [SiteController::class, 'publish'])->name('sites.publish');
            Route::delete('sites/{site}/publish', [SiteController::class, 'unpublish'])->name('sites.unpublish');
            Route::get('sites/{site}/preview', [SiteController::class, 'preview'])->name('sites.preview');
            Route::put('sites/{site}/preview', [SiteController::class, 'livePreview'])->middleware('throttle:120,1')->name('sites.preview.live');
            Route::get('sites/{site}/media', [SiteMediaController::class, 'index'])->name('sites.media.index');
            Route::post('sites/{site}/media', [SiteMediaController::class, 'store'])->middleware('throttle:30,1')->name('sites.media.store');
            Route::delete('sites/{site}/media/{media}', [SiteMediaController::class, 'destroy'])->name('sites.media.destroy');
            Route::put('sites/{site}/domain', [SiteDomainController::class, 'store'])->name('sites.domain.store');
            Route::post('sites/{site}/domain/verify', [SiteDomainController::class, 'verify'])->middleware('throttle:10,1')->name('sites.domain.verify');
            Route::delete('sites/{site}/domain', [SiteDomainController::class, 'destroy'])->name('sites.domain.destroy');
            Route::put('sites/{site}/google', [SiteDomainController::class, 'updateGoogle'])->name('sites.google.update');

            Route::post('sites/{site}/pay-early', [BillingController::class, 'payEarly'])->middleware('throttle:10,1')->name('sites.pay-early');
        });

        Route::post('billing/refresh', [BillingController::class, 'refresh'])->middleware('throttle:10,1')->name('billing.refresh');
        Route::post('invoices/{invoice}/payments', [BillingController::class, 'submitPayment'])->middleware('throttle:10,1')->name('invoices.payments.store');

        // System admins (accounts with admin access on Hub): every customer's website.
        Route::prefix('admin')->name('admin.')->middleware('platform.admin')->group(function () {
            Route::get('websites', [Admin\WebsiteController::class, 'index'])->name('websites.index');
            Route::get('websites/{site}', [Admin\WebsiteController::class, 'show'])->name('websites.show');
        });
    });
});
