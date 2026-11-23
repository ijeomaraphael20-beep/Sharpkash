<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crypto_assets', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->comment('Full name e.g. Bitcoin');
            $table->string('symbol', 20)->unique()->comment('Ticker e.g. BTC');
            $table->string('network_name', 100)->nullable()->comment('e.g. Bitcoin, Ethereum, Tron');
            $table->string('contract_address', 255)->nullable()->comment('For ERC-20/TRC-20 tokens');
            $table->unsignedTinyInteger('decimals')->default(8)->comment('Number of decimal places');
            $table->string('logo_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_tradeable')->default(true)->comment('Available for buy/sell');
            $table->boolean('is_deposit_enabled')->default(true);
            $table->boolean('is_withdrawal_enabled')->default(true);
            $table->decimal('min_buy', 20, 8)->default(0);
            $table->decimal('max_buy', 20, 8)->nullable();
            $table->decimal('min_sell', 20, 8)->default(0);
            $table->decimal('max_sell', 20, 8)->nullable();
            $table->decimal('min_deposit', 20, 8)->default(0);
            $table->decimal('min_withdrawal', 20, 8)->default(0);
            $table->decimal('withdrawal_fee', 20, 8)->default(0)->comment('Network fee for withdrawals');
            $table->timestamps();

            $table->index('symbol');
            $table->index('is_active');
            $table->index('is_tradeable');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crypto_assets');
    }
};
