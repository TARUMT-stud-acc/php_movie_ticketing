<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('booking_seats', function (Blueprint $table) {
            $table->id('bookingSeatID');
            $table->foreignId('seatID')->constrained('seats', 'seatID');
            $table->foreignId('bookingID')->constrained('bookings', 'bookingID');
            $table->foreignId('showtimeID')->constrained('showtimes', 'showtimeID');
            $table->decimal('price', 8, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('booking_seats');
    }
};
