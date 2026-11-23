<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('currency_id');
            $table->char('currency_code', 10)->nullable()->comment('Denormalized currency code for fast lookup');
            $table->decimal('balance', 20, 8)->default(0)->comment('Available balance');
            $table->decimal('locked_balance', 20, 8)->default(0)->comment('Funds locked in pending transactions');
            $table->decimal('total_deposited', 20, 8)->default(0)->comment('Lifetime deposits');
            $table->decimal('total_withdrawn', 20, 8)->default(0)->comment('Lifetime withdrawals');
            $table->unsignedBigInteger('ledger_account_id')->nullable()->comment('Associated double-entry ledger account');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_primary')->default(false)->comment('Primary wallet for the currency');
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('currency_id')->references('id')->on('currencies');
            $table->foreign('ledger_account_id')->references('id')->on('ledger_accounts')->nullOnDelete();

            $table->unique(['user_id', 'currency_id']);
            $table->index('uuid');
            $table->index('user_id');
            $table->index('currency_id');
            $table->index('is_active');
            $table->index('ledger_account_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallets');
    }
};
