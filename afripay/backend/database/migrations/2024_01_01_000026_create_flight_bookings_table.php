<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flight_bookings', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('search_id')->nullable();
            $table->string('pnr', 50)->nullable()->unique()->comment('Airline booking reference / PNR');
            $table->enum('trip_type', ['oneway', 'return', 'multicity'])->default('oneway');
            $table->string('origin', 10);
            $table->string('destination', 10);
            $table->date('departure_date');
            $table->date('return_date')->nullable();
            $table->timestamp('departure_at')->nullable();
            $table->timestamp('arrival_at')->nullable();
            $table->string('airline', 150);
            $table->string('airline_code', 10)->nullable();
            $table->string('flight_number', 30);
            $table->enum('cabin_class', ['economy', 'premium_economy', 'business', 'first'])->default('economy');
            $table->enum('status', ['pending', 'confirmed', 'cancelled', 'refunded', 'failed'])->default('pending');
            $table->decimal('base_amount', 20, 8)->default(0);
            $table->decimal('taxes_amount', 20, 8)->default(0);
            $table->decimal('service_fee', 20, 8)->default(0);
            $table->decimal('total_amount', 20, 8);
            $table->char('currency_code', 10)->default('NGN');
            $table->unsignedBigInteger('transaction_id')->nullable();
            $table->string('provider_reference')->nullable();
            $table->json('provider_response')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone', 30)->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamp('booked_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('search_id')->references('id')->on('flight_searches')->nullOnDelete();
            $table->foreign('transaction_id')->references('id')->on('transactions')->nullOnDelete();

            $table->index('uuid');
            $table->index('user_id');
            $table->index('search_id');
            $table->index('pnr');
            $table->index('status');
            $table->index('departure_date');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flight_bookings');
    }
};
