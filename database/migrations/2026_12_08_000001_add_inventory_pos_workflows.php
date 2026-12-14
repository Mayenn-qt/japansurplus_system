<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('location_tags', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->date('production_date')->nullable()->after('date_last_sold');
            $table->foreignId('location_tag_id')->nullable()->after('location')
                ->constrained('location_tags')->nullOnDelete();
        });

        foreach (DB::table('products')->whereNotNull('location')->where('location', '<>', '')->get(['id', 'location']) as $product) {
            $name = trim($product->location);
            if ($name === '') {
                continue;
            }

            $tagId = DB::table('location_tags')->where('name', $name)->value('id');
            if (! $tagId) {
                $tagId = DB::table('location_tags')->insertGetId([
                    'name' => $name,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('products')->where('id', $product->id)->update(['location_tag_id' => $tagId]);
        }

        Schema::table('product_sets', function (Blueprint $table) {
            $table->text('description')->nullable()->after('name');
        });

        Schema::create('discounts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->decimal('min_purchase', 10, 2)->default(0);
            $table->string('discount_type', 20);
            $table->decimal('discount_value', 10, 2);
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('applicable_condition')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->foreignId('discount_id')->nullable()->after('discount')
                ->constrained('discounts')->nullOnDelete();
            $table->foreignId('discount_authorized_by')->nullable()->after('discount_id')
                ->constrained('users')->nullOnDelete();
        });

        Schema::create('stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('source_branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('target_branch_id')->constrained('branches')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->string('status', 20)->default('pending');
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_transfers');

        Schema::table('sales', function (Blueprint $table) {
            $table->dropConstrainedForeignId('discount_authorized_by');
            $table->dropConstrainedForeignId('discount_id');
        });
        Schema::dropIfExists('discounts');

        Schema::table('product_sets', function (Blueprint $table) {
            $table->dropColumn('description');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('location_tag_id');
            $table->dropColumn('production_date');
        });
        Schema::dropIfExists('location_tags');
    }
};
