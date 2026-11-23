<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crypto_rates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('asset_id');
            $table->decimal('buy_rate', 20, 8)->comment('Rate at which platform sells crypto to user (NGN per 1 crypto)');
            $table->decimal('sell_rate', 20, 8)->comment('Rate at which platform buys crypto from user (NGN per 1 crypto)');
            $table->decimal('market_rate', 20, 8)->comment('Current market rate reference');
            $table->decimal('spread_percentage', 5, 4)->default(0)->comment('Spread percentage applied');
            $table->char('quote_currency', 10)->default('NGN')->comment('Quote currency for the rate');
            $table->string('source', 100)->nullable()->comment('Rate source: binance, coingecko, manual');
            $table->boolean('is_active')->default(true);
            $table->timestamp('expires_at')->nullable()->comment('Rate validity expiry');
            $table->timestamps();

            $table->foreign('asset_id')->references('id')->on('crypto_assets')->cascadeOnDelete();

            $table->index('asset_id');
            $table->index('is_active');
            $table->index('expires_at');
            $table->index(['asset_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crypto_rates');
    }
};
