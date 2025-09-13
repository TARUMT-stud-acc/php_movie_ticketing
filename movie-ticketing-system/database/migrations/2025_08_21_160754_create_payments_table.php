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
        Schema::create('payments', function (Blueprint $table) {
            $table->id('paymentID');
            $table->foreignId('bookingID')->constrained('bookings', 'bookingID');
            $table->decimal('amount', 10, 2);
            $table->string('paymentMethod'); // credit_card, debit_card, online_banking, etc.
            $table->string('paymentStatus')->default('pending'); // pending, completed, failed
            $table->timestamp('paymentTime')->nullable();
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
        Schema::dropIfExists('payments');
    }
};
