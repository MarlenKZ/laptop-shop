<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')
                ->constrained('categories')
                ->restrictOnDelete();
            $table->string('sku')->unique();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2)->default(0);
            $table->boolean('is_price_negotiable')->default(false);
            $table->boolean('is_unique')->default(true);
            $table->integer('quantity')->default(1);
            $table->string('status')->default('in_stock'); // in_stock, on_order, sold
            $table->boolean('is_active')->default(true);
            $table->timestamp('sold_at')->nullable();
            $table->timestamps();

            $table->index(['category_id', 'is_active', 'status']);
            $table->index('price');
            $table->index('sold_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
