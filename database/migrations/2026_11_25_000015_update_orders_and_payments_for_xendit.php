<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('payment_url', 500)->nullable()->after('payment_type');
            $table->string('xendit_invoice_id', 100)->nullable()->after('payment_url');
            $table->string('xendit_external_id', 80)->nullable()->after('xendit_invoice_id');
            $table->dropColumn(['snap_token', 'midtrans_order_id']);
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->dropIndex(['midtrans_transaction_id']);
            $table->renameColumn('midtrans_transaction_id', 'provider_transaction_id');
            $table->index('provider_transaction_id');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropIndex(['provider_transaction_id']);
            $table->renameColumn('provider_transaction_id', 'midtrans_transaction_id');
            $table->index('midtrans_transaction_id');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->string('snap_token')->nullable()->after('payment_type');
            $table->string('midtrans_order_id', 80)->nullable()->after('snap_token');
            $table->dropColumn(['payment_url', 'xendit_invoice_id', 'xendit_external_id']);
        });
    }
};
