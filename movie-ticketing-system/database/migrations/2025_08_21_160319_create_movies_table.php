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
        Schema::create('movies', function (Blueprint $table) {
            $table->id('movieID');
            $table->string('movieTitle');
            $table->string('genre');
            $table->string('language');
            $table->integer('duration'); // in minutes
            $table->string('ratings')->nullable();
            $table->string('category')->nullable();
            $table->string('moviePoster')->nullable();
            $table->text('description')->nullable();
            $table->string('status')->default('upcoming'); // upcoming, showing, ended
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
        Schema::dropIfExists('movies');
    }
};
