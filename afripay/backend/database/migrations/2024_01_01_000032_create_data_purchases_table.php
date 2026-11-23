<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_purchases', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('wallet_id');
            $table->unsignedBigInteger('transaction_id')->nullable();
            $table->unsignedBigInteger('provider_id');
            $table->unsignedBigInteger('package_id');
            $table->text('phone_number')->comment('Encrypted recipient phone number');
            $table->decimal('amount', 20, 8);
            $table->char('currency_code', 10)->default('NGN');
            $table->enum('status', ['pending', 'processing', 'successful', 'failed'])->default('pending');
            $table->string('provider_reference')->nullable();
            $table->json('provider_response')->nullable();
            $table->string('idempotency_key', 100)->nullable()->unique();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('wallet_id')->references('id')->on('wallets');
            $table->foreign('transaction_id')->references('id')->on('transactions')->nullOnDelete();
            $table->foreign('provider_id')->references('id')->on('telecom_providers');
            $table->foreign('package_id')->references('id')->on('data_packages');

            $table->index('uuid');
            $table->index('user_id');
            $table->index('wallet_id');
            $table->index('provider_id');
            $table->index('package_id');
            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_purchases');
    }
};
