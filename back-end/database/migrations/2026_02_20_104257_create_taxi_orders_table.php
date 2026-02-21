<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('taxi_orders', function (Blueprint $table) {
            $table->id();
            // Order details
            $table->string('type');
            $table->string('car_model');
            $table->integer('seats_number');
            $table->decimal('price', 10, 2);

            // Customer information
            $table->string('name');
            $table->string('phone');

            // Location information
            $table->string('pickup_location');
            $table->string('neighborhood');

            // Date and status
            $table->dateTime('pickup_date')->nullable();

            $table->enum('status', ['pending', 'confirmed', 'shipped', 'delivered', 'cancelled'])->default('pending');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('taxi_orders');
    }
};
