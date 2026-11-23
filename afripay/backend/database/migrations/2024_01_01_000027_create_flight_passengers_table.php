<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flight_passengers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('booking_id');
            $table->enum('type', ['adult', 'child', 'infant'])->default('adult');
            $table->string('title', 20);
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->date('date_of_birth');
            $table->enum('gender', ['male', 'female', 'other']);
            $table->char('nationality', 3)->comment('ISO country code');
            $table->text('passport_number')->nullable()->comment('Encrypted passport number');
            $table->date('passport_expiry')->nullable();
            $table->string('ticket_number', 50)->nullable();
            $table->timestamps();

            $table->foreign('booking_id')->references('id')->on('flight_bookings')->cascadeOnDelete();

            $table->index('booking_id');
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flight_passengers');
    }
};
