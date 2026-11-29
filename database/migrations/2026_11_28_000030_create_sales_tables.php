<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_number', 40)->unique();
            $table->foreignId('shift_id')->constrained('shifts');
            $table->foreignId('cashier_id')->constrained('users');
            $table->string('cashier_name');
            $table->string('method', 10); // CASH | QRIS | DEBT
            $table->bigInteger('total_amount');
            $table->bigInteger('cash_received')->nullable();
            $table->bigInteger('change_amount')->nullable();
            $table->string('status', 20)->default('FINAL'); // FINAL | VOID
            // SETTLED|REFUND_PENDING|REFUND_FAILED|MANUAL_RECONCILIATION|REFUNDED|NOT_APPLICABLE
            $table->string('settlement_status', 30)->default('SETTLED');
            $table->foreignId('resident_id')->nullable()->constrained('residents');
            $table->string('resident_name')->nullable();
            $table->date('due_date')->nullable();
            $table->unsignedBigInteger('void_request_id')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->unsignedBigInteger('void_refund_shift_id')->nullable();
            $table->timestamps();
            $table->index('created_at');
            $table->index('status');
        });

        Schema::create('transaction_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products');
            $table->string('product_name');            // snapshot
            $table->string('unit_name', 40);           // snapshot
            $table->unsignedBigInteger('conversion_ratio'); // snapshot
            $table->bigInteger('qty');
            $table->bigInteger('base_qty');
            $table->bigInteger('sell_price');          // snapshot harga per satuan jual
            $table->bigInteger('subtotal');
            $table->bigInteger('hpp_snapshot')->nullable(); // HPP acuan per satuan dasar saat transaksi
            $table->timestamps();
        });

        Schema::create('debt_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions');
            $table->foreignId('resident_id')->constrained('residents');
            $table->bigInteger('original_amount');
            $table->bigInteger('remaining_amount');
            $table->date('due_date');
            $table->string('status', 20)->default('OPEN'); // OPEN | PAID | VOID
            $table->timestamps();
            $table->index('resident_id');
            $table->index('due_date');
            $table->index('status');
        });

        Schema::create('debt_payments', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_number', 40)->unique();
            $table->foreignId('resident_id')->constrained('residents');
            $table->foreignId('cashier_id')->constrained('users');
            $table->foreignId('shift_id')->constrained('shifts');
            $table->string('method', 10); // CASH | QRIS
            $table->bigInteger('amount');
            $table->bigInteger('remaining_after');
            $table->string('status', 20)->default('COMPLETED');
            $table->timestamps();
        });

        Schema::create('debt_payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('debt_payment_id')->constrained('debt_payments')->cascadeOnDelete();
            $table->foreignId('debt_invoice_id')->constrained('debt_invoices');
            $table->bigInteger('amount');
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('purpose', 20); // sale | debt_payment
            $table->string('method', 10)->default('QRIS');
            $table->bigInteger('amount');
            $table->string('provider', 30);
            $table->string('provider_charge_id')->nullable()->index();
            $table->string('idempotency_key', 120)->unique();
            $table->string('status', 20); // PENDING|SUCCEEDED|FAILED|EXPIRED|UNKNOWN
            $table->timestamp('expires_at')->nullable();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('shift_id')->constrained('shifts');
            $table->unsignedBigInteger('transaction_id')->nullable();
            $table->unsignedBigInteger('debt_payment_id')->nullable();
            $table->json('meta')->nullable(); // keranjang / resident / nominal untuk finalisasi
            $table->timestamp('verified_at')->nullable();
            $table->string('refund_id')->nullable();
            $table->string('refund_status', 30)->nullable();
            $table->timestamps();
            $table->index('status');
        });

        Schema::create('void_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions');
            $table->foreignId('requested_by')->constrained('users');
            $table->text('reason');
            $table->string('status', 20)->default('PENDING'); // PENDING|APPLIED|REJECTED|CANCELLED|EXPIRED
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->string('approval_method', 10)->nullable(); // PIN | REMOTE
            $table->timestamp('approved_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('void_requests');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('debt_payment_allocations');
        Schema::dropIfExists('debt_payments');
        Schema::dropIfExists('debt_invoices');
        Schema::dropIfExists('transaction_items');
        Schema::dropIfExists('transactions');
    }
};
