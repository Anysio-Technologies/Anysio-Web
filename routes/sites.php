<?php

use App\Http\Controllers\Hub\HubWebhookController;
use App\Http\Controllers\PublicSiteController;
use App\Http\Controllers\SiteMediaController;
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

// Pictures customers uploaded (ids are unguessable; served only while the website is paid for or on trial).
Route::get('site-media/{media}', [SiteMediaController::class, 'show'])->where('media', '[0-9a-hjkmnp-tv-z]{26}')->name('site-media');

// The web server asks here before issuing an HTTPS certificate for a customer's own domain.
Route::get('_tls/ask', [PublicSiteController::class, 'tlsAsk'])->middleware('throttle:120,1')->name('tls-ask');

// Asked by this app itself: does a customer's own domain reach it?
Route::get('_domain/check', [PublicSiteController::class, 'domainCheck'])->middleware('throttle:120,1')->name('domain-check');

Route::domain('{subdomain}.'.config('sites.public_domain'))->where(['subdomain' => '[a-z0-9-]{1,63}'])->group(function () {
    Route::get('/', [PublicSiteController::class, 'show'])->name('public-site');
    Route::get('robots.txt', [PublicSiteController::class, 'robots']);
    Route::get('sitemap.xml', [PublicSiteController::class, 'sitemap']);
});

// Any other host is a customer's own domain (checked against verified site_domains).
Route::get('/', [PublicSiteController::class, 'showOwnDomain'])->name('own-domain-site');
Route::get('robots.txt', [PublicSiteController::class, 'robots']);
Route::get('sitemap.xml', [PublicSiteController::class, 'sitemap']);
