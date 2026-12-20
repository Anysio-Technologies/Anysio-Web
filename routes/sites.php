<?php

use App\Http\Controllers\Hub\HubWebhookController;
use App\Http\Controllers\PublicSiteController;
use Illuminate\Support\Facades\Route;

/*
 * Published websites and their files. No session, cookies or CSRF here (middleware group "site"),
 * so a visitor's browser never sends portal cookies to, or receives any from, a customer's website.
 */

// Signed events from Hub. Any host name, so Hub can reach this app by its Docker or internal address.
Route::post('hub/webhook', HubWebhookController::class)->middleware('throttle:300,1')->name('hub.webhook');

// Design files and colours, used by the portal preview and by every published website.
Route::get('site-assets/{template}/{path}', [PublicSiteController::class, 'asset'])
    ->where(['template' => '[a-z0-9-]+', 'path' => '[a-z0-9/_.-]+'])->name('site-assets');
Route::get('site-theme/{primary}-{accent}.css', [PublicSiteController::class, 'theme'])
    ->where(['primary' => '[0-9a-fA-F]{6}', 'accent' => '[0-9a-fA-F]{6}'])->name('site-theme');

Route::domain('{subdomain}.'.config('sites.public_domain'))->where(['subdomain' => '[a-z0-9-]{1,63}'])->group(function () {
    Route::get('/', [PublicSiteController::class, 'show'])->name('public-site');
    Route::get('robots.txt', [PublicSiteController::class, 'robots']);
});
