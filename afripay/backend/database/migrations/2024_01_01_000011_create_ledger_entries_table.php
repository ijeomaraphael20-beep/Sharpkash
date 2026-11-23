<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('transaction_id')->nullable()->comment('FK to transactions - nullable for system journal entries');
            $table->unsignedBigInteger('ledger_account_id');
            $table->enum('type', ['debit', 'credit']);
            $table->decimal('amount', 20, 8);
            $table->decimal('balance_after', 20, 8)->comment('Running balance of the account after this entry');
            $table->char('currency_code', 10)->nullable();
            $table->string('description', 500)->nullable();
            $table->string('reference', 100)->nullable()->comment('Cross-reference for reconciliation');
            $table->json('metadata')->nullable();
            $table->timestamps();
            // IMMUTABLE - no soft deletes, no updates after creation
            // Application must enforce immutability - no update queries on this table

            $table->foreign('transaction_id')->references('id')->on('transactions')->nullOnDelete();
            $table->foreign('ledger_account_id')->references('id')->on('ledger_accounts');

            $table->index('uuid');
            $table->index('transaction_id');
            $table->index('ledger_account_id');
            $table->index('type');
            $table->index('reference');
            $table->index('created_at');
            $table->index(['ledger_account_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_entries');
    }
};
