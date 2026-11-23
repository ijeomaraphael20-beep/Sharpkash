<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->char('code', 2)->unique();
            $table->string('phone_code', 10);
            $table->char('currency_code', 10);
            $table->string('flag_emoji', 10)->nullable();
            $table->string('flag_url')->nullable();
            $table->string('capital', 100)->nullable();
            $table->string('region', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_supported')->default(false);
            $table->timestamps();

            $table->index('code');
            $table->index('currency_code');
            $table->index('is_active');
            $table->index('is_supported');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('countries');
    }
};
