<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('email')->unique();
            $table->string('phone', 20)->unique()->nullable();
            $table->unsignedBigInteger('country_id')->nullable();
            $table->string('password');
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('phone_verified_at')->nullable();
            $table->string('referral_code', 20)->unique();
            $table->unsignedBigInteger('referred_by')->nullable();
            $table->enum('status', ['active', 'suspended', 'banned'])->default('active');
            $table->unsignedTinyInteger('kyc_level')->default(0)->comment('0=unverified,1=basic,2=intermediate,3=full');
            $table->boolean('is_admin')->default(false);
            $table->boolean('two_factor_enabled')->default(false);
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->string('remember_token', 100)->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('country_id')->references('id')->on('countries')->nullOnDelete();
            $table->foreign('referred_by')->references('id')->on('users')->nullOnDelete();

            $table->index('uuid');
            $table->index('email');
            $table->index('phone');
            $table->index('referral_code');
            $table->index('referred_by');
            $table->index('status');
            $table->index('kyc_level');
            $table->index('country_id');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
