<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** When the customer's own domain opened over HTTPS. Until then <name>.anysio.com stays the website's address. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_domains', function (Blueprint $table) {
            $table->timestamp('ready_at')->nullable()->after('verified_at');
        });

        // On cPanel, sites:connect-domains sets it after checking the domain.
        if (config('sites.cpanel.document_root') === '') {
            DB::table('site_domains')->update(['ready_at' => DB::raw('verified_at')]);
        }
    }

    public function down(): void
    {
        Schema::table('site_domains', fn (Blueprint $table) => $table->dropColumn('ready_at'));
    }
};
