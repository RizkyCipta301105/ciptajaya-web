<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Barang ATK (pulpen, buku, map) tidak butuh file desain, jadi pesanannya tidak boleh
 * tertahan di status Menunggu File.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->boolean('requires_design_file')->default(true)->after('file_guidelines');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn('requires_design_file');
        });
    }
};
