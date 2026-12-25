<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Payment links: a shareable page (/l/{code}) that starts a normal Fonepay checkout.
// Money is stored in paisa (Rs 1 = 100 paisa) like the rest of the platform.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('code', 24)->unique();
            $table->string('title', 120);
            $table->string('description', 255)->nullable();
            $table->string('amount_type', 10)->default('fixed'); // fixed | customer
            $table->unsignedBigInteger('amount')->nullable();     // fixed amount in paisa
            $table->unsignedBigInteger('min_amount')->nullable(); // customer-entered limits, paisa
            $table->unsignedBigInteger('max_amount')->nullable();
            $table->string('provider', 20)->default('fonepay');
            $table->unsignedInteger('max_uses')->nullable();      // null = unlimited
            $table->timestamp('expires_at')->nullable();
            $table->string('success_url')->nullable();
            $table->string('reference_prefix', 12)->nullable();
            $table->string('prefill_name', 120)->nullable();
            $table->string('prefill_phone', 30)->nullable();
            $table->string('prefill_email', 120)->nullable();
            $table->boolean('collect_address')->default(false);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->index(['business_id', 'created_at']);
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->unsignedBigInteger('payment_link_id')->nullable()->after('business_id');
            $table->string('customer_phone', 30)->nullable()->after('customer');
            $table->string('customer_email', 120)->nullable()->after('customer_phone');
            $table->string('customer_address', 255)->nullable()->after('customer_email');
            $table->index('payment_link_id');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex(['payment_link_id']);
            $table->dropColumn(['payment_link_id', 'customer_phone', 'customer_email', 'customer_address']);
        });

        Schema::dropIfExists('payment_links');
    }
};
