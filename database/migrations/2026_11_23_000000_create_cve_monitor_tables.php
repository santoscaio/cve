<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('tech')->nullable();
            $table->json('terms');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('cve_entries', function (Blueprint $table) {
            $table->id();
            $table->string('cve_id')->unique();
            $table->string('title');
            $table->string('url');
            $table->decimal('cvss', 4, 1)->nullable();
            $table->boolean('kev')->default(false);
            $table->string('product_label')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->text('excerpt')->nullable();
            $table->timestamps();
        });

        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cve_entry_id')->constrained()->cascadeOnDelete();
            $table->string('matched_term');
            $table->date('alert_on');
            $table->timestamps();

            $table->unique(['product_id', 'cve_entry_id']);
            $table->index(['product_id', 'alert_on']);
        });

        Schema::create('sync_states', function (Blueprint $table) {
            $table->id();
            $table->timestamp('bootstrapped_at')->nullable();
            $table->timestamp('last_run_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_states');
        Schema::dropIfExists('alerts');
        Schema::dropIfExists('cve_entries');
        Schema::dropIfExists('products');
    }
};
