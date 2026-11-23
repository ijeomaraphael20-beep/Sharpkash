<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crypto_orders', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('asset_id');
            $table->enum('type', ['buy', 'sell']);
            $table->enum('status', [
                'pending',
                'processing',
                'completed',
                'failed',
                'cancelled',
            ])->default('pending');
            $table->decimal('amount_crypto', 20, 8)->comment('Amount of crypto being bought/sold');
            $table->decimal('amount_ngn', 20, 8)->comment('Equivalent fiat amount in NGN');
            $table->decimal('rate_used', 20, 8)->comment('Exchange rate locked at order creation');
            $table->decimal('fee', 20, 8)->default(0)->comment('Platform fee');
            $table->unsignedBigInteger('transaction_id')->nullable();
            $table->string('idempotency_key', 100)->unique()->comment('Client idempotency key');
            $table->json('metadata')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('failure_reason')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('asset_id')->references('id')->on('crypto_assets');
            $table->foreign('transaction_id')->references('id')->on('transactions')->nullOnDelete();

            $table->index('uuid');
            $table->index('user_id');
            $table->index('asset_id');
            $table->index('type');
            $table->index('status');
            $table->index('idempotency_key');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crypto_orders');
    }
};
