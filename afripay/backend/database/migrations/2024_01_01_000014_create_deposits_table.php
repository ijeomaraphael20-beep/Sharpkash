<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deposits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('wallet_id');
            $table->unsignedBigInteger('payment_method_id');
            $table->decimal('amount', 20, 8)->comment('Amount user is depositing');
            $table->decimal('fee', 20, 8)->default(0)->comment('Processing fee charged');
            $table->decimal('net_amount', 20, 8)->comment('Amount credited to wallet after fee');
            $table->char('currency_code', 10);
            $table->enum('status', [
                'pending',
                'processing',
                'completed',
                'failed',
                'cancelled',
                'refunded',
            ])->default('pending');
            $table->string('provider_reference')->nullable()->comment('Payment provider transaction reference');
            $table->json('provider_response')->nullable();
            $table->boolean('webhook_verified')->default(false)->comment('Payment confirmed via webhook');
            $table->string('checkout_url')->nullable()->comment('Redirect URL for gateway payments');
            $table->timestamp('expires_at')->nullable()->comment('Payment session expiry');
            $table->timestamps();

            $table->foreign('transaction_id')->references('id')->on('transactions');
            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('wallet_id')->references('id')->on('wallets');
            $table->foreign('payment_method_id')->references('id')->on('payment_methods');

            $table->index('transaction_id');
            $table->index('user_id');
            $table->index('wallet_id');
            $table->index('status');
            $table->index('provider_reference');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deposits');
    }
};
