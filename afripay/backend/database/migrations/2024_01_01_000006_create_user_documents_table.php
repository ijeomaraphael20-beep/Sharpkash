<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->enum('document_type', [
                'national_id',
                'passport',
                'drivers_license',
                'voters_card',
                'residence_permit',
                'bvn_slip',
                'utility_bill',
                'bank_statement',
            ]);
            $table->text('document_number')->nullable()->comment('Encrypted document number');
            $table->string('front_image')->nullable()->comment('Storage path');
            $table->string('back_image')->nullable()->comment('Storage path');
            $table->string('selfie_image')->nullable()->comment('Storage path');
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('reviewed_by')->references('id')->on('users')->nullOnDelete();

            $table->index('user_id');
            $table->index('status');
            $table->index('document_type');
            $table->index('reviewed_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_documents');
    }
};
