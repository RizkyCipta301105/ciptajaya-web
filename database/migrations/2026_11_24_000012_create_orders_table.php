<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('order_number')->unique();
            $table->string('status', 40)->default('menunggu_pembayaran')->index();
            $table->enum('delivery_method', ['pickup', 'delivery']);
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('branch_snapshot')->nullable();
            $table->string('recipient_name');
            $table->string('recipient_phone', 30);
            $table->text('shipping_address')->nullable();
            $table->text('customer_notes')->nullable();
            $table->unsignedBigInteger('subtotal_amount');
            $table->unsignedBigInteger('shipping_cost')->nullable();
            $table->unsignedBigInteger('total_amount');
            $table->string('payment_status', 30)->default('unpaid');
            $table->string('snap_token')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status', 'created_at']);
        });

        Schema::create('order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name');
            $table->string('product_sku', 60);
            $table->enum('pricing_type', ['satuan', 'meteran']);
            $table->string('unit_label', 30);
            $table->string('variant_name')->nullable();
            $table->decimal('length', 6, 2)->nullable();
            $table->decimal('width', 6, 2)->nullable();
            $table->decimal('area', 8, 2)->nullable();
            $table->json('finishing_snapshot')->nullable();
            $table->unsignedInteger('qty');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('unit_price');
            $table->unsignedBigInteger('finishing_total')->default(0);
            $table->unsignedBigInteger('subtotal');
            $table->string('design_file_path')->nullable();
            $table->string('design_file_name')->nullable();
            $table->string('design_file_mime', 100)->nullable();
            $table->unsignedBigInteger('design_file_size')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
