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
        Schema::create('post_likes', function (Blueprint $table) {
            $table->id('postLikeID');
            $table->foreignId('userID')->constrained('users', 'userID');
            $table->foreignId('postID')->constrained('posts', 'postID');
            $table->timestamp('postLikeTime')->useCurrent();
            $table->timestamps();
            
            $table->unique(['userID', 'postID']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('post_likes');
    }
};
