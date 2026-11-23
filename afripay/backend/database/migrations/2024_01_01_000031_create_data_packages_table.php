<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_packages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('provider_id');
            $table->string('name', 150);
            $table->string('code', 100)->comment('Provider variation / plan code');
            $table->string('data_allowance', 50)->comment('e.g. 1GB, 5GB, 10GB');
            $table->unsignedInteger('validity_days')->default(30);
            $table->decimal('price', 20, 8);
            $table->char('currency_code', 10)->default('NGN');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->foreign('provider_id')->references('id')->on('telecom_providers')->cascadeOnDelete();

            $table->unique(['provider_id', 'code']);
            $table->index('provider_id');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_packages');
    }
};
