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
        Schema::create('comment_likes', function (Blueprint $table) {
            $table->id('commentLikesID');
            $table->foreignId('userID')->constrained('users', 'userID');
            $table->foreignId('commentID')->constrained('comments', 'commentID');
            $table->timestamp('commentLikeTime')->useCurrent();
            $table->timestamps();
            
            $table->unique(['userID', 'commentID']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('comment_likes');
    }
};
