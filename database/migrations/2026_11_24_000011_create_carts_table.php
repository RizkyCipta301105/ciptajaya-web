<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('cart_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('length', 6, 2)->nullable();
            $table->decimal('width', 6, 2)->nullable();
            $table->decimal('area', 8, 2)->nullable();
            $table->json('finishing_option_ids')->nullable();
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
        Schema::dropIfExists('cart_items');
        Schema::dropIfExists('carts');
    }
};
