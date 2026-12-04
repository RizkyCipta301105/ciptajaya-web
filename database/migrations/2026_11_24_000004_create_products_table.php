<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subcategory_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('sku')->unique();
            $table->string('short_description')->nullable();
            $table->text('description');
            $table->enum('pricing_type', ['satuan', 'meteran'])->default('satuan');
            $table->string('unit_label', 30)->default('pcs');
            $table->unsignedBigInteger('base_price');
            $table->unsignedInteger('min_order')->default(1);
            $table->decimal('min_width', 6, 2)->nullable();
            $table->decimal('min_length', 6, 2)->nullable();
            $table->decimal('min_area', 6, 2)->nullable();
            $table->unsignedSmallInteger('lead_time_days')->default(1);
            $table->unsignedInteger('weight_grams')->default(100);
            $table->string('thumbnail')->nullable();
            $table->json('gallery')->nullable();
            $table->string('file_guidelines')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('sold_count')->default(0);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['category_id', 'is_active']);
            $table->index('pricing_type');
            $table->index('base_price');
            $table->index('sold_count');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
