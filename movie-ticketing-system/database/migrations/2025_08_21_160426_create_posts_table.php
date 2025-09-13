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
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('userID')->constrained('users', 'userID');
            $table->string('title');
            $table->text('content');
            $table->string('image_path')->nullable();
            $table->integer('noOfLikes')->default(0);
            $table->integer('noOfComments')->default(0);
            $table->timestamp('createdTime')->useCurrent();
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
        Schema::dropIfExists('posts');
    }
};
