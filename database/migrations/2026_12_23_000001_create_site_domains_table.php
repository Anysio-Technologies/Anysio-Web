<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A customer's own domain (e.g. mybusiness.com). Served, and given an HTTPS certificate, only after the
     * customer proves they own it with a DNS TXT record, so nobody can take over a domain that points here.
     */
    public function up(): void
    {
        Schema::create('site_domains', function (Blueprint $table) {
            $table->ulid('id')->primary();
            // One own domain per website for now (it also answers on www.).
            $table->foreignUlid('site_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('host')->unique();
            $table->string('verification_token', 64);
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();
        });

        Schema::table('sites', function (Blueprint $table) {
            // Google Search Console "HTML tag" code, printed as <meta name="google-site-verification">.
            $table->string('google_verification', 100)->nullable()->after('theme');
        });
    }

    public function down(): void
    {
        Schema::table('sites', fn (Blueprint $table) => $table->dropColumn('google_verification'));
        Schema::dropIfExists('site_domains');
    }
};
