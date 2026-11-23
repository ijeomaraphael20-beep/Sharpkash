<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallet_accounts', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('wallet_id');
            $table->string('provider', 50)->comment('paystack, flutterwave, providus, wema, etc.');
            $table->string('bank_name', 150);
            $table->string('bank_code', 20)->nullable();
            $table->string('account_number', 30)->unique()->comment('Dedicated virtual NUBAN / account number');
            $table->string('account_name', 255);
            $table->char('currency_code', 10)->default('NGN');
            $table->string('provider_reference')->nullable();
            $table->json('provider_response')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('wallet_id')->references('id')->on('wallets')->cascadeOnDelete();

            $table->index('uuid');
            $table->index('wallet_id');
            $table->index('provider');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_accounts');
    }
};
