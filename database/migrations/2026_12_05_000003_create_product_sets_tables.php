<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_sets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->decimal('set_price', 10, 2);
            $table->timestamps();
        });

        Schema::create('product_set_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_set_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->timestamps();
            $table->unique(['product_set_id', 'product_id']);
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->foreignId('product_set_id')
                ->nullable()
                ->constrained('product_sets')
                ->nullOnDelete();
            $table->string('set_name')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropForeign(['product_set_id']);
            $table->dropColumn(['product_set_id', 'set_name']);
        });

        Schema::dropIfExists('product_set_items');
        Schema::dropIfExists('product_sets');
    }
};
