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
            $table->id('postID');
            $table->foreignId('userID')->constrained('users', 'userID');
            $table->string('postTitle');
            $table->text('postContent');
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
