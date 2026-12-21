<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            // Set by a ARTHIXPAY admin. A suspended business cannot sign in, use the API or make QRs.
            $table->timestamp('suspended_at')->nullable()->after('plan_renews_at');
            $table->string('suspension_reason', 300)->nullable()->after('suspended_at');
        });
    }

    public function down(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->dropColumn(['suspended_at', 'suspension_reason']);
        });
    }
};
