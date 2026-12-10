<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Print dokumen dihitung per lembar. Produk yang ditandai counts_pdf_pages mengisi jumlah lembar
 * dari halaman PDF yang diunggah, dan jumlah halaman hasil hitungan server disimpan per item
 * supaya admin bisa mencocokkannya saat cek file.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->boolean('counts_pdf_pages')->default(false)->after('requires_design_file');
        });

        Schema::table('cart_items', function (Blueprint $table): void {
            $table->unsignedInteger('design_page_count')->nullable()->after('design_file_size');
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->unsignedInteger('design_page_count')->nullable()->after('design_file_size');
        });

        // Database yang sudah berisi data seeder lama ikut mendapat tanda ini tanpa perlu seed ulang.
        DB::table('products')
            ->whereIn('slug', ['print-warna', 'print-hitam-putih'])
            ->update(['counts_pdf_pages' => true]);
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropColumn('design_page_count');
        });

        Schema::table('cart_items', function (Blueprint $table): void {
            $table->dropColumn('design_page_count');
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn('counts_pdf_pages');
        });
    }
};
