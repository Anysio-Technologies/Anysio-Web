<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Which system admin changed which customer's website, and when.
        Schema::create('admin_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('site_id')->constrained()->cascadeOnDelete();
            $table->string('action', 60);
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->nullable();
        });

        // When Hub last changed the account, so a late webhook cannot undo a newer one (e.g. removed admin access).
        Schema::table('users', fn (Blueprint $table) => $table->timestamp('hub_updated_at')->nullable()->after('is_platform_admin'));
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('hub_updated_at'));
        Schema::dropIfExists('admin_activities');
    }
};
