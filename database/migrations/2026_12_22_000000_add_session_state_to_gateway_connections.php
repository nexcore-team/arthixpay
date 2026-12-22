<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Keeps the Fonepay sign-in (token, merchant ids) in the database, so every server
        // instance and every restart reuses it instead of signing in again for each QR.
        Schema::table('gateway_connections', function (Blueprint $table): void {
            $table->longText('session_state')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('gateway_connections', function (Blueprint $table): void {
            $table->dropColumn('session_state');
        });
    }
};
