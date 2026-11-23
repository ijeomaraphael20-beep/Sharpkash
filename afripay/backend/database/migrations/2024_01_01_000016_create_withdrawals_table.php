<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('withdrawals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('wallet_id');
            $table->unsignedBigInteger('bank_account_id')->nullable()->comment('NULL for crypto withdrawals');
            $table->decimal('amount', 20, 8)->comment('Gross withdrawal amount');
            $table->decimal('fee', 20, 8)->default(0);
            $table->decimal('net_amount', 20, 8)->comment('Amount received after fee');
            $table->char('currency_code', 10);
            $table->enum('status', [
                'pending',
                'processing',
                'completed',
                'failed',
                'cancelled',
                'reversed',
            ])->default('pending');
            $table->string('provider_reference')->nullable();
            $table->json('provider_response')->nullable();
            $table->text('failure_reason')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->foreign('transaction_id')->references('id')->on('transactions');
            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('wallet_id')->references('id')->on('wallets');
            $table->foreign('bank_account_id')->references('id')->on('bank_accounts')->nullOnDelete();

            $table->index('transaction_id');
            $table->index('user_id');
            $table->index('wallet_id');
            $table->index('bank_account_id');
            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('withdrawals');
    }
};
