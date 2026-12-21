<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('mode', 10)->default('live')->after('channel');
            $table->string('return_url')->nullable()->after('qr_text');
            $table->string('idempotency_key', 80)->nullable()->after('return_url');
            $table->timestamp('webhook_sent_at')->nullable()->after('paid_at');
            $table->index(['business_id', 'idempotency_key']);
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex(['business_id', 'idempotency_key']);
            $table->dropColumn(['mode', 'return_url', 'idempotency_key', 'webhook_sent_at']);
        });
    }
};
