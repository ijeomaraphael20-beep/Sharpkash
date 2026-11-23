<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bill_providers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('category_id');
            $table->string('name', 150);
            $table->string('slug', 100)->unique();
            $table->unsignedBigInteger('country_id');
            $table->string('biller_code', 100)->comment('Provider/aggregator biller identifier');
            $table->string('service_type', 100)->comment('prepaid, postpaid, cable_tv, internet, water, education, etc.');
            $table->boolean('requires_validation')->default(true);
            $table->string('validation_field_label', 100)->nullable()->comment('e.g. Meter Number, Smartcard Number');
            $table->decimal('min_amount', 20, 8)->default(0);
            $table->decimal('max_amount', 20, 8)->nullable();
            $table->decimal('service_fee', 20, 8)->default(0);
            $table->json('packages')->nullable()->comment('Optional predefined plans/bouquets');
            $table->boolean('is_active')->default(true);
            $table->string('logo_url')->nullable();
            $table->timestamps();

            $table->foreign('category_id')->references('id')->on('bill_categories')->cascadeOnDelete();
            $table->foreign('country_id')->references('id')->on('countries');

            $table->index('category_id');
            $table->index('slug');
            $table->index('country_id');
            $table->index('biller_code');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bill_providers');
    }
};
