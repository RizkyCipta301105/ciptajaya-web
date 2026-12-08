<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Konfirmasi sebelum cetak: admin mengecek file desain tiap item (ukuran, warna, jumlah)
 * dan menyetujui atau meminta revisi sebelum pesanan dikerjakan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table): void {
            // null = belum dicek, approved = siap cetak, revision = pelanggan perlu kirim ulang.
            $table->string('file_review_status', 20)->nullable()->after('design_file_size');
            $table->string('file_review_note', 500)->nullable()->after('file_review_status');
            $table->timestamp('file_reviewed_at')->nullable()->after('file_review_note');
            $table->foreignId('file_reviewed_by')->nullable()->after('file_reviewed_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('file_reviewed_by');
            $table->dropColumn(['file_review_status', 'file_review_note', 'file_reviewed_at']);
        });
    }
};
