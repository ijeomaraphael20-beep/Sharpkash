<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_transfers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('from_wallet_id');
            $table->string('bank_code', 20);
            $table->string('bank_name', 150);
            $table->text('account_number')->comment('Encrypted recipient account number');
            $table->string('account_name', 255);
            $table->decimal('amount', 20, 8);
            $table->decimal('fee', 20, 8)->default(0);
            $table->char('currency_code', 10);
            $table->enum('status', [
                'pending',
                'processing',
                'completed',
                'failed',
                'reversed',
            ])->default('pending');
            $table->string('provider_reference')->nullable();
            $table->json('provider_response')->nullable();
            $table->text('narration')->nullable()->comment('Transfer narration');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->foreign('transaction_id')->references('id')->on('transactions');
            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('from_wallet_id')->references('id')->on('wallets');

            $table->index('transaction_id');
            $table->index('user_id');
            $table->index('from_wallet_id');
            $table->index('status');
            $table->index('provider_reference');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_transfers');
    }
};
