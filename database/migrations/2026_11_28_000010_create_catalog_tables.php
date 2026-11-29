<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        // Semua uang = bigint integer IDR. Stok & qty = integer satuan dasar.
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('categories');
            $table->string('name')->index();
            $table->string('base_unit', 40);
            $table->string('internal_code', 60)->unique();
            $table->bigInteger('base_price')->default(0);
            $table->bigInteger('hpp_reference')->nullable(); // HPP acuan per satuan dasar (harga beli terakhir)
            $table->bigInteger('stock')->default(0);          // satuan dasar
            $table->bigInteger('min_stock')->default(0);
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('product_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products');
            $table->string('unit_name', 40);
            $table->unsignedBigInteger('conversion_ratio'); // 1 satuan ini = N satuan dasar
            $table->bigInteger('sell_price');
            $table->string('barcode', 80)->nullable()->unique(); // unik lintas produk/satuan
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->unique(['product_id', 'unit_name']);
        });

        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->string('supplier_name');
            $table->date('purchase_date');
            $table->foreignId('created_by')->constrained('users');
            $table->bigInteger('total_amount');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained('purchases')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products');
            $table->bigInteger('qty');
            $table->string('unit_name', 40);
            $table->unsignedBigInteger('conversion_ratio');
            $table->bigInteger('base_qty');
            $table->bigInteger('total_buy_amount');
            $table->bigInteger('hpp_per_base');
            $table->timestamps();
        });

        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products');
            $table->string('type', 30); // OPNAME_PLUS|OPNAME_MINUS|DAMAGED|LOST|RETURN_TO_SUPPLIER|CORRECTION
            $table->bigInteger('recorded_stock');
            $table->bigInteger('physical_stock')->nullable(); // hanya opname
            $table->bigInteger('delta');
            $table->text('reason');
            $table->string('status', 30)->default('PENDING_APPROVAL'); // PENDING_APPROVAL|APPLIED|REJECTED|EXPIRED
            $table->foreignId('requested_by')->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->text('decision_note')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_adjustments');
        Schema::dropIfExists('purchase_items');
        Schema::dropIfExists('purchases');
        Schema::dropIfExists('product_units');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
    }
};
