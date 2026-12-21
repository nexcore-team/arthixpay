<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Money is stored in paisa (Rs 1 = 100 paisa) so that sums are exact.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('businesses', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 100);
            $table->string('description', 150)->nullable();
            $table->string('plan', 30)->default('pay-as-you-go');
            $table->string('requested_plan', 30)->nullable();
            $table->string('webhook_url')->nullable();
            $table->text('webhook_secret')->nullable();
            $table->string('verification', 20)->default('none');
            $table->text('verification_note')->nullable();
            $table->string('legal_name', 150)->nullable();
            $table->string('business_type', 40)->nullable();
            $table->string('registration_number', 50)->nullable();
            $table->string('pan_number', 9)->nullable();
            $table->string('address')->nullable();
            $table->string('phone', 20)->nullable();
            $table->json('documents')->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('business_id')->nullable()->constrained()->nullOnDelete();
            $table->string('role', 20)->default('owner');
            $table->string('avatar')->nullable();
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 40)->unique();
            $table->string('order_id', 60);
            $table->string('customer', 120)->nullable();
            $table->string('channel', 20);
            $table->unsignedBigInteger('amount');
            $table->string('status', 20)->default('pending');
            // Fonepay dynamic QR + automatic verification.
            $table->text('qr_text')->nullable();
            $table->string('fonepay_txn_id', 40)->nullable()->unique(); // one payment settles one order
            $table->string('fonepay_ref', 64)->nullable();
            $table->timestamp('last_check_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['business_id', 'created_at']);
        });

        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('description', 160);
            $table->bigInteger('amount');
            $table->bigInteger('balance_after');
            $table->string('status', 20)->default('completed');
            $table->string('method', 20)->default('wallet');
            $table->timestamps();
            $table->index(['business_id', 'id']);
        });

        Schema::create('api_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('mode', 10);
            $table->string('last_four', 4);
            $table->string('hash', 64)->unique();
            $table->dateTime('last_used_at')->nullable();
            $table->timestamps();
        });

        Schema::create('gateway_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 20);
            $table->boolean('enabled')->default(false);
            $table->text('credentials')->nullable();
            // Automatic verification against the provider: pending | verified | failed.
            $table->string('status', 12)->default('pending');
            $table->string('verify_note')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->unique(['business_id', 'channel']);
        });

        Schema::create('team_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('email', 150)->index();
            $table->string('role', 20);
            $table->dateTime('expires_at');
            $table->timestamps();
            $table->unique(['business_id', 'email']);
        });
    }

    public function down(): void
    {
        foreach (['team_invitations', 'gateway_connections', 'api_keys', 'ledger_entries', 'transactions'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('business_id');
            $table->dropColumn(['role', 'avatar']);
        });

        Schema::dropIfExists('businesses');
    }
};
