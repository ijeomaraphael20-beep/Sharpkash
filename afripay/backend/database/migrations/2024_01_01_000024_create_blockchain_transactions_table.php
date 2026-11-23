<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blockchain_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('txhash', 255)->unique();
            $table->string('network', 50);
            $table->string('asset_symbol', 20)->nullable();
            $table->string('from_address', 255);
            $table->string('to_address', 255);
            $table->decimal('amount', 20, 8);
            $table->decimal('fee', 20, 8)->default(0);
            $table->enum('status', ['pending', 'confirming', 'confirmed', 'failed'])->default('pending');
            $table->unsignedInteger('confirmations')->default(0);
            $table->unsignedBigInteger('block_number')->nullable();
            $table->json('raw_data')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();

            $table->index('txhash');
            $table->index('network');
            $table->index('from_address');
            $table->index('to_address');
            $table->index('status');
            $table->index('block_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blockchain_transactions');
    }
};
