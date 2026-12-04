<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('payment_type', 60)->nullable()->after('payment_status');
            $table->string('midtrans_order_id', 80)->nullable()->after('snap_token');
            $table->timestamp('receipt_sent_at')->nullable()->after('paid_at');
            $table->index('payment_status');
        });

        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('midtrans_transaction_id', 100)->nullable()->index();
            $table->string('payment_type', 60)->nullable();
            $table->unsignedBigInteger('gross_amount');
            $table->string('status', 30)->index();
            $table->json('raw_payload')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex(['payment_status']);
            $table->dropColumn(['payment_type', 'midtrans_order_id', 'receipt_sent_at']);
        });
    }
};
