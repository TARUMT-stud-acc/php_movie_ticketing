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
        Schema::create('seats', function (Blueprint $table) {
            $table->id('seatID');
            $table->foreignId('hallID')->constrained('halls', 'hallID');
            $table->string('seatNumber'); // e.g., A1, A2, B1, etc.
            $table->string('seatRow'); // e.g., A, B, C, etc.
            $table->string('seatStatus')->default('available'); // available, reserved, disabled
            $table->decimal('seatPrice', 8, 2);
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
        Schema::dropIfExists('seats');
    }
};
