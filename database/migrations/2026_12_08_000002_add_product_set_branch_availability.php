<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_set_branches', function (Blueprint $table) {
            $table->foreignId('product_set_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->primary(['product_set_id', 'branch_id']);
        });

        $branchIds = DB::table('branches')->pluck('id');
        foreach (DB::table('product_sets')->pluck('id') as $productSetId) {
            foreach ($branchIds as $branchId) {
                DB::table('product_set_branches')->insert([
                    'product_set_id' => $productSetId,
                    'branch_id' => $branchId,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_set_branches');
    }
};
