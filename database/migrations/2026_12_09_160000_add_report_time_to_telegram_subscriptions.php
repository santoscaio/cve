<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('telegram_subscriptions', function (Blueprint $table) {
            $table->time('report_time')->default('21:00:00');
            $table->date('reported_on')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('telegram_subscriptions', function (Blueprint $table) {
            $table->dropColumn(['report_time', 'reported_on']);
        });
    }
};
