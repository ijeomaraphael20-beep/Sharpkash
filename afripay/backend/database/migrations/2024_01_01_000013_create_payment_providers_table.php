<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_providers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 100)->unique();
            $table->enum('type', ['payment_gateway', 'bank_transfer', 'crypto', 'mobile_money', 'ussd']);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_sandbox')->default(true)->comment('Sandbox/test mode active');
            $table->text('config')->nullable()->comment('Encrypted JSON configuration (API keys etc.)');
            $table->json('supported_countries')->nullable()->comment('Array of ISO-2 country codes');
            $table->json('supported_currencies')->nullable()->comment('Array of currency codes');
            $table->decimal('daily_limit', 20, 8)->nullable()->comment('Provider daily transaction limit');
            $table->decimal('per_transaction_limit', 20, 8)->nullable();
            $table->string('webhook_secret')->nullable()->comment('Webhook signature secret');
            $table->timestamps();

            $table->index('slug');
            $table->index('type');
            $table->index('is_active');
        });

        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('type', 100)->comment('card, bank_transfer, mobile_money, ussd, etc.');
            $table->unsignedBigInteger('provider_id');
            $table->boolean('is_active')->default(true);
            $table->decimal('min_amount', 20, 8)->default(0);
            $table->decimal('max_amount', 20, 8)->nullable();
            $table->enum('fee_type', ['fixed', 'percentage', 'mixed'])->default('fixed');
            $table->decimal('fee_amount', 20, 8)->default(0)->comment('Fixed fee amount');
            $table->decimal('fee_percentage', 5, 4)->default(0)->comment('Percentage fee e.g. 1.5000 = 1.5%');
            $table->decimal('fee_cap', 20, 8)->nullable()->comment('Maximum fee for percentage-based');
            $table->json('countries')->nullable()->comment('Specific countries this method is available in');
            $table->timestamps();

            $table->foreign('provider_id')->references('id')->on('payment_providers')->cascadeOnDelete();

            $table->index('provider_id');
            $table->index('type');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_methods');
        Schema::dropIfExists('payment_providers');
    }
};
