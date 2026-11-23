<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('user_id');
            $table->enum('type', [
                'deposit',
                'withdrawal',
                'transfer',
                'crypto_buy',
                'crypto_sell',
                'crypto_deposit',
                'crypto_withdrawal',
                'airtime',
                'data',
                'bill',
                'flight',
                'fee',
                'refund',
                'referral_reward',
                'reversal',
                'exchange',
            ]);
            $table->enum('status', [
                'pending',
                'processing',
                'completed',
                'failed',
                'reversed',
                'refunded',
                'cancelled',
            ])->default('pending');
            $table->decimal('amount', 20, 8)->comment('Gross transaction amount');
            $table->decimal('fee', 20, 8)->default(0)->comment('Total fees charged');
            $table->decimal('net_amount', 20, 8)->comment('Amount after fees');
            $table->char('currency_code', 10);
            $table->text('description')->nullable();
            $table->string('reference', 100)->unique()->comment('Internal unique reference');
            $table->string('idempotency_key', 100)->nullable()->unique()->comment('Client-side idempotency key');
            $table->unsignedBigInteger('from_wallet_id')->nullable();
            $table->unsignedBigInteger('to_wallet_id')->nullable();
            $table->string('provider_reference')->nullable()->comment('Third-party provider reference');
            $table->json('provider_response')->nullable()->comment('Raw provider response payload');
            $table->json('metadata')->nullable()->comment('Additional transaction metadata');
            $table->string('ip_address', 45)->nullable();
            $table->boolean('is_flagged')->default(false)->comment('Flagged by AML/Fraud screening');
            $table->string('flag_reason', 255)->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->text('failed_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('from_wallet_id')->references('id')->on('wallets')->nullOnDelete();
            $table->foreign('to_wallet_id')->references('id')->on('wallets')->nullOnDelete();

            $table->index('uuid');
            $table->index('user_id');
            $table->index('type');
            $table->index('status');
            $table->index('reference');
            $table->index('idempotency_key');
            $table->index('currency_code');
            $table->index('from_wallet_id');
            $table->index('to_wallet_id');
            $table->index('created_at');
            $table->index('completed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
