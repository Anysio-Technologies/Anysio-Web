<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The page builder: a website is a list of sections (type, layout, background, content) plus a look
     * (theme) and business details (settings), stored as one JSON document in sites.page.
     * Websites saved before this keep working: Site::page() converts their old content on the fly.
     */
    public function up(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->json('page')->nullable()->after('theme');
        });

        // Photos and logos customers upload. Files live on the private "local" disk; re-encoded on upload.
        Schema::create('site_media', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('site_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('mime', 40);
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->unsignedInteger('bytes');
            $table->string('original_name', 150)->nullable();
            $table->timestamps();
            $table->index(['site_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_media');
        Schema::table('sites', function (Blueprint $table) {
            $table->dropColumn('page');
        });
    }
};
