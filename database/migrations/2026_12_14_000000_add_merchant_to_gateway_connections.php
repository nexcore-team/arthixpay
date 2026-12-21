<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gateway_connections', function (Blueprint $table) {
            // Public merchant profile reported by the provider (shown to ARTHIXPAY admins). Never a secret.
            $table->string('merchant_name', 150)->nullable()->after('status');
            $table->string('merchant_city', 80)->nullable()->after('merchant_name');
            $table->string('merchant_ref', 40)->nullable()->after('merchant_city');
        });
    }

    public function down(): void
    {
        Schema::table('gateway_connections', function (Blueprint $table) {
            $table->dropColumn(['merchant_name', 'merchant_city', 'merchant_ref']);
        });
    }
};
