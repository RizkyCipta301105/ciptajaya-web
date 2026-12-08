<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Toko menerima bayar tunai saat ambil dan DP 50% untuk produk yang dikerjakan mitra.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            // Dikerjakan bersama mitra percetakan: pesanan wajib DP sebelum dikerjakan.
            $table->boolean('is_partner_made')->default(false)->after('lead_time_days');
        });

        Schema::table('orders', function (Blueprint $table): void {
            // online = bayar lewat Xendit, cash = bayar tunai di toko.
            $table->string('payment_method', 20)->default('online')->after('payment_status');
            $table->unsignedBigInteger('down_payment_amount')->nullable()->after('total_amount');
            $table->unsignedBigInteger('amount_paid')->default(0)->after('down_payment_amount');
            // Nominal invoice Xendit yang sedang terbuka (DP, sisa, atau total).
            $table->unsignedBigInteger('payment_due_amount')->nullable()->after('amount_paid');
            // Kapan pesanan masuk antrean kerja. Dasar urutan antrean dan perkiraan selesai.
            $table->timestamp('queued_at')->nullable()->index()->after('paid_at');
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->string('method', 20)->default('xendit')->after('order_id');
            // full = lunas sekaligus, dp = uang muka, remaining = pelunasan sisa.
            $table->string('purpose', 20)->default('full')->after('method');
            $table->foreignId('received_by')->nullable()->after('paid_at')->constrained('users')->nullOnDelete();
        });

        // Pesanan lama yang sudah lunas: tercatat dibayar penuh dan masuk antrean sejak dibayar.
        DB::table('orders')->where('payment_status', 'paid')->update([
            'amount_paid' => DB::raw('total_amount'),
            'queued_at' => DB::raw('COALESCE(paid_at, created_at)'),
        ]);
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('received_by');
            $table->dropColumn(['method', 'purpose']);
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex(['queued_at']);
            $table->dropColumn(['payment_method', 'down_payment_amount', 'amount_paid', 'payment_due_amount', 'queued_at']);
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn('is_partner_made');
        });
    }
};
