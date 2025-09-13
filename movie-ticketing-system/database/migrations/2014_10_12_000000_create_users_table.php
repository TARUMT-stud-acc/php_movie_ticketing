<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id('userID'); // Change to userID
            $table->foreignId('securityQuestionID')->constrained('security_questions', 'securityQuestionID');
            $table->string('email')->unique();
            $table->string('phoneNo')->nullable();
            $table->string('firstName');
            $table->string('lastName');
            $table->integer('loyaltyPoints')->default(0);
            $table->string('securityAnswer');
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('users');
    }
};
