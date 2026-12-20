<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A customer's website. Content is data checked against its design's fields (site.json), never code.
        Schema::create('sites', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('template', 60)->nullable();
            // <subdomain>.anysio.com. Null until the customer picks one.
            $table->string('subdomain', 40)->nullable()->unique();
            $table->json('content')->nullable();
            $table->json('theme')->nullable();
            // What visitors see: a copy of name, template, content and theme taken when the customer publishes.
            $table->json('published')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Copies of Hub subscriptions for product "web": one per website (reference = site id). Hub is the source of truth.
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('site_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('reference', 64)->default('');
            $table->string('label')->nullable();
            $table->string('status', 20);
            $table->string('plan_name')->nullable();
            $table->string('currency', 3)->default('MYR');
            $table->unsignedBigInteger('price')->default(0);
            $table->date('trial_ends_at')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->timestamp('hub_updated_at')->nullable();
            $table->timestamps();
        });

        // Copies of Hub invoices for those subscriptions.
        Schema::create('invoices', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->ulid('subscription_id')->index();
            $table->string('invoice_no');
            $table->string('description');
            $table->string('currency', 3)->default('MYR');
            $table->unsignedBigInteger('total_amount');
            $table->unsignedBigInteger('amount_paid')->default(0);
            $table->unsignedBigInteger('amount_balance');
            $table->string('status', 20);
            $table->date('due_date')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('hub_updated_at')->nullable();
            $table->timestamps();
        });

        // Receipts customers upload here. The same id is used on Hub, where Anysio approves or rejects them.
        Schema::create('invoice_payments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 100)->nullable();
            $table->string('proof_path');
            $table->string('status', 20)->default('pending');
            $table->text('remarks')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_payments');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('sites');
    }
};
