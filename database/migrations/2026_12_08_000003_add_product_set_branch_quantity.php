<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_set_branches', function (Blueprint $table) {
            $table->unsignedInteger('quantity')->default(0)->after('branch_id');
        });
    }

    public function down(): void
    {
        Schema::table('product_set_branches', function (Blueprint $table) {
            $table->dropColumn('quantity');
        });
    }
};
