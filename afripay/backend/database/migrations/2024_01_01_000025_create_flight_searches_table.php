<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flight_searches', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('origin', 10)->comment('IATA airport code e.g. LOS');
            $table->string('destination', 10)->comment('IATA airport code e.g. LHR');
            $table->date('departure_date');
            $table->date('return_date')->nullable();
            $table->enum('trip_type', ['oneway', 'return', 'multicity'])->default('oneway');
            $table->unsignedTinyInteger('adults')->default(1);
            $table->unsignedTinyInteger('children')->default(0);
            $table->unsignedTinyInteger('infants')->default(0);
            $table->enum('cabin_class', ['economy', 'premium_economy', 'business', 'first'])->default('economy');
            $table->json('provider_response')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();

            $table->index('uuid');
            $table->index('user_id');
            $table->index(['origin', 'destination', 'departure_date']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flight_searches');
    }
};
