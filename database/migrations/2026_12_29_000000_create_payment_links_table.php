<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('public_id', 40)->unique();
            $table->string('title', 120);
            $table->string('description', 500)->nullable();
            $table->unsignedBigInteger('amount')->nullable();
            $table->boolean('allow_custom_amount')->default(false);
            $table->unsignedBigInteger('minimum_amount')->nullable();
            $table->unsignedBigInteger('maximum_amount')->nullable();
            $table->string('status', 16)->default('active');
            $table->timestamp('expires_at')->nullable();
            $table->string('redirect_url', 255)->nullable();
            $table->boolean('collect_customer')->default(true);
            $table->unsignedInteger('max_payments')->nullable();
            $table->timestamps();
            $table->index(['business_id', 'status', 'created_at']);
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignId('payment_link_id')->nullable()->after('business_id')->constrained('payment_links')->nullOnDelete();
            $table->index(['payment_link_id', 'status']);
            $table->string('customer_email', 150)->nullable();
            $table->string('customer_phone', 30)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payment_link_id');
            $table->dropColumn(['customer_email', 'customer_phone']);
        });
        Schema::dropIfExists('payment_links');
    }
};
