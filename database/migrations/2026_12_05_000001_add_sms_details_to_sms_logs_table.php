<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sms_logs', function (Blueprint $table) {
            $table->string('recipient_name')->nullable();
            $table->string('phone_number');
            $table->text('message');
            $table->string('status');
            $table->text('api_response')->nullable();
            $table->index('phone_number');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::table('sms_logs', function (Blueprint $table) {
            $table->dropIndex(['phone_number']);
            $table->dropIndex(['status']);
            $table->dropColumn([
                'recipient_name',
                'phone_number',
                'message',
                'status',
                'api_response',
            ]);
        });
    }
};
