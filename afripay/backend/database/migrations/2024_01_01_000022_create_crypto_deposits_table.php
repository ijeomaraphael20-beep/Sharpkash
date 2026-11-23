<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crypto_deposits', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('asset_id');
            $table->unsignedBigInteger('wallet_id');
            $table->string('network', 50)->comment('BTC, ERC20, TRC20, BEP20, etc.');
            $table->string('address', 255)->comment('Assigned deposit address');
            $table->string('memo_tag', 100)->nullable()->comment('Optional destination tag/memo');
            $table->decimal('amount', 20, 8)->default(0);
            $table->string('blockchain_txhash', 255)->nullable()->unique();
            $table->enum('status', ['pending', 'confirming', 'completed', 'failed'])->default('pending');
            $table->unsignedInteger('confirmations')->default(0);
            $table->unsignedInteger('required_confirmations')->default(3);
            $table->unsignedBigInteger('transaction_id')->nullable();
            $table->json('provider_response')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('asset_id')->references('id')->on('crypto_assets');
            $table->foreign('wallet_id')->references('id')->on('wallets');
            $table->foreign('transaction_id')->references('id')->on('transactions')->nullOnDelete();

            $table->index('uuid');
            $table->index('user_id');
            $table->index('asset_id');
            $table->index('wallet_id');
            $table->index('address');
            $table->index('blockchain_txhash');
            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crypto_deposits');
    }
};
