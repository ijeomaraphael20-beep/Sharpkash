<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ledger_accounts', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('user_id')->nullable()->comment('NULL for system accounts');
            $table->enum('type', ['asset', 'liability', 'equity', 'income', 'expense']);
            $table->string('code', 20)->unique()->comment('Chart of accounts code, e.g. ASSET-NGN-001');
            $table->string('name', 150);
            $table->char('currency_code', 10);
            $table->decimal('balance', 20, 8)->default(0)->comment('Running balance - must stay in sync with entries');
            $table->boolean('is_system')->default(false)->comment('System accounts cannot be modified by users');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            // NO soft deletes on ledger_accounts - immutable record

            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();

            $table->index('uuid');
            $table->index('user_id');
            $table->index('type');
            $table->index('code');
            $table->index('currency_code');
            $table->index('is_system');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_accounts');
    }
};
