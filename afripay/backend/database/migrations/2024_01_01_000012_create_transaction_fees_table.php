<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaction_fees', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->enum('fee_type', [
                'processing_fee',
                'service_fee',
                'transfer_fee',
                'withdrawal_fee',
                'conversion_fee',
                'platform_fee',
                'provider_fee',
                'tax',
                'vat',
            ]);
            $table->decimal('amount', 20, 8);
            $table->char('currency_code', 10);
            $table->string('description', 255)->nullable();
            $table->timestamps();

            $table->foreign('transaction_id')->references('id')->on('transactions')->cascadeOnDelete();

            $table->index('transaction_id');
            $table->index('fee_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_fees');
    }
};
