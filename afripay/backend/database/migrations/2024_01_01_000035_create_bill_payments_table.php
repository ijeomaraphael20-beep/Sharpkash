<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bill_payments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('wallet_id');
            $table->unsignedBigInteger('transaction_id')->nullable();
            $table->unsignedBigInteger('provider_id');
            $table->text('account_number')->comment('Encrypted meter number, smartcard, or customer account');
            $table->string('account_name', 255)->nullable();
            $table->string('package_code', 100)->nullable();
            $table->decimal('amount', 20, 8);
            $table->decimal('fee', 20, 8)->default(0);
            $table->char('currency_code', 10)->default('NGN');
            $table->enum('status', ['pending', 'processing', 'successful', 'failed'])->default('pending');
            $table->string('token', 255)->nullable()->comment('Prepaid electricity token or voucher pin');
            $table->string('units', 50)->nullable()->comment('Electricity kWh units delivered');
            $table->string('provider_reference')->nullable();
            $table->json('provider_response')->nullable();
            $table->string('idempotency_key', 100)->nullable()->unique();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('wallet_id')->references('id')->on('wallets');
            $table->foreign('transaction_id')->references('id')->on('transactions')->nullOnDelete();
            $table->foreign('provider_id')->references('id')->on('bill_providers');

            $table->index('uuid');
            $table->index('user_id');
            $table->index('wallet_id');
            $table->index('provider_id');
            $table->index('status');
            $table->index('provider_reference');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bill_payments');
    }
};
