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
        Schema::create('post_hashtags', function (Blueprint $table) {
            $table->id('postHashtagID');
            $table->foreignId('postID')->constrained('posts', 'postID');
            $table->foreignId('hashtagID')->constrained('hashtags', 'hashtagID');
            $table->integer('noOfHashTags')->default(1);
            $table->timestamps();
            
            $table->unique(['postID', 'hashtagID']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('post_hashtags');
    }
};
