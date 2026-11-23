<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telecom_providers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 100)->unique();
            $table->unsignedBigInteger('country_id');
            $table->string('network_code', 50)->comment('Provider/VTU network identifier');
            $table->boolean('is_active')->default(true);
            $table->boolean('airtime_enabled')->default(true);
            $table->boolean('data_enabled')->default(true);
            $table->decimal('min_airtime', 20, 8)->default(50);
            $table->decimal('max_airtime', 20, 8)->default(50000);
            $table->string('logo_url')->nullable();
            $table->timestamps();

            $table->foreign('country_id')->references('id')->on('countries');

            $table->index('slug');
            $table->index('country_id');
            $table->index('network_code');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telecom_providers');
    }
};
