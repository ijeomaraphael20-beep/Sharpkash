<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('bank_code', 20)->comment('Bank sort code or CBN bank code');
            $table->string('bank_name', 150);
            $table->text('account_number')->comment('Encrypted account number');
            $table->string('account_name', 255)->comment('Account holder name from bank verification');
            $table->string('country_code', 2)->default('NG');
            $table->boolean('is_verified')->default(false)->comment('Account verified via provider name enquiry');
            $table->boolean('is_primary')->default(false)->comment('Primary withdrawal account');
            $table->string('verification_reference')->nullable()->comment('Bank verification reference');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();

            $table->index('user_id');
            $table->index('is_verified');
            $table->index('is_primary');
            $table->index('country_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_accounts');
    }
};
