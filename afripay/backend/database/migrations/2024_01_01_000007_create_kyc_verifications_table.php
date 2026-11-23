<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kyc_verifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedTinyInteger('level')->comment('1=basic,2=intermediate,3=full');
            $table->enum('status', ['pending', 'processing', 'approved', 'rejected', 'expired'])->default('pending');
            $table->boolean('bvn_verified')->default(false);
            $table->boolean('nin_verified')->default(false);
            $table->boolean('document_verified')->default(false);
            $table->boolean('address_verified')->default(false);
            $table->boolean('selfie_verified')->default(false);
            $table->boolean('liveness_verified')->default(false);
            $table->string('provider_reference')->nullable()->comment('KYC provider reference ID');
            $table->json('provider_response')->nullable()->comment('Raw response from KYC provider');
            $table->text('notes')->nullable()->comment('Internal reviewer notes');
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('reviewed_by')->references('id')->on('users')->nullOnDelete();

            $table->index('user_id');
            $table->index('level');
            $table->index('status');
            $table->index('reviewed_by');
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kyc_verifications');
    }
};
