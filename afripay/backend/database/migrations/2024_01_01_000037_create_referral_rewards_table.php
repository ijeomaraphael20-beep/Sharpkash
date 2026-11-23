<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referral_rewards', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('referral_id');
            $table->unsignedBigInteger('user_id');
            $table->enum('type', ['signup_bonus', 'transaction_bonus'])->default('signup_bonus');
            $table->decimal('amount', 20, 8);
            $table->char('currency_code', 10)->default('NGN');
            $table->enum('status', ['pending', 'credited', 'cancelled'])->default('pending');
            $table->unsignedBigInteger('transaction_id')->nullable();
            $table->timestamp('credited_at')->nullable();
            $table->timestamps();

            $table->foreign('referral_id')->references('id')->on('referrals')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('transaction_id')->references('id')->on('transactions')->nullOnDelete();

            $table->index('referral_id');
            $table->index('user_id');
            $table->index('type');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_rewards');
    }
};
