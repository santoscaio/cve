<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telegram_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('bot_token');
            $table->string('chat_id');
            $table->timestamps();
        });

        Schema::create('telegram_subscription_product', function (Blueprint $table) {
            $table->id();
            $table->foreignId('telegram_subscription_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unique(['telegram_subscription_id', 'product_id'], 'telegram_subscription_product_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telegram_subscription_product');
        Schema::dropIfExists('telegram_subscriptions');
    }
};
