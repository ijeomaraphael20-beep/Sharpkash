<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reconciliation_records', function (Blueprint $table) {
            $table->id();
            $table->string('type', 100)->comment('deposit, withdrawal, settlement, ledger, crypto');
            $table->string('reference', 150);
            $table->unsignedBigInteger('transaction_id')->nullable();
            $table->decimal('expected_amount', 20, 8);
            $table->decimal('actual_amount', 20, 8);
            $table->decimal('difference', 20, 8)->default(0);
            $table->char('currency_code', 10)->default('NGN');
            $table->enum('status', ['matched', 'unmatched', 'investigating', 'resolved'])->default('unmatched');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('resolved_by')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->foreign('transaction_id')->references('id')->on('transactions')->nullOnDelete();
            $table->foreign('resolved_by')->references('id')->on('users')->nullOnDelete();

            $table->index('type');
            $table->index('reference');
            $table->index('transaction_id');
            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reconciliation_records');
    }
};
