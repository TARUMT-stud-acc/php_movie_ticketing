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
        Schema::create('seat_schedules', function (Blueprint $table) {
            $table->id('seatScheduleID');
            $table->foreignId('seatID')->constrained('seats', 'seatID');
            $table->foreignId('showtimeID')->constrained('showtimes', 'showtimeID');
            $table->string('status')->default('available'); // available, reserved, locked, disabled
            $table->timestamp('lockedAt')->nullable();
            $table->foreignId('lockedBy')->nullable()->constrained('users', 'userID');
            $table->timestamps();
            
            $table->unique(['seatID', 'showtimeID']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('seat_schedules');
    }
};
