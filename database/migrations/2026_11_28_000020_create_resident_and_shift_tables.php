<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('residents', function (Blueprint $table) {
            $table->id();
            $table->text('nik_encrypted');                // Crypt::encryptString
            $table->string('nik_hash', 64)->unique();     // blind index (HMAC) untuk unik + pencarian
            $table->string('nik_last4', 4);
            $table->string('name')->index();
            $table->text('address');
            $table->string('phone', 30);
            $table->bigInteger('limit_amount')->default(0);
            $table->bigInteger('outstanding_amount_cache')->default(0);
            // PENDING_VERIFICATION|ACTIVE|BLOCKED_OVERDUE|BLOCKED_LIMIT|INACTIVE|REJECTED
            $table->string('status', 30)->default('PENDING_VERIFICATION')->index();
            $table->boolean('wa_consent')->default(false);
            $table->boolean('wa_opt_out')->default(false);
            $table->text('notes')->nullable();
            $table->text('rejected_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('credit_exceptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resident_id')->constrained('residents');
            $table->foreignId('approved_by')->constrained('users');
            $table->text('reason');
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->unsignedBigInteger('transaction_id')->nullable();
            $table->timestamps();
        });

        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cashier_id')->constrained('users');
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();
            $table->bigInteger('opening_cash');
            $table->bigInteger('expected_cash')->nullable();
            $table->bigInteger('counted_cash')->nullable();
            $table->bigInteger('discrepancy')->nullable();
            $table->text('discrepancy_note')->nullable();
            $table->text('open_note')->nullable();
            $table->string('status', 30)->default('ACTIVE'); // ACTIVE|CLOSED|CLOSED_WITH_DISCREPANCY
            $table->json('summary')->nullable();
            $table->timestamps();
            $table->index(['cashier_id', 'status']);
        });

        Schema::create('sequences', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->unsignedBigInteger('value')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sequences');
        Schema::dropIfExists('shifts');
        Schema::dropIfExists('credit_exceptions');
        Schema::dropIfExists('residents');
    }
};
