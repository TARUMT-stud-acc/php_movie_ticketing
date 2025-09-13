<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UsersTableSeeder extends Seeder
{
    public function run()
    {
        DB::table('users')->insert([
            [
                'securityQuestionID' => 1,
                'email' => 'admin@cinemahub.com',
                'phoneNo' => '0123456789',
                'firstName' => 'Admin',
                'lastName' => 'User',
                'loyaltyPoints' => 1000,
                'securityAnswer' => Hash::make('adminnick'),
                'password' => Hash::make('password123'),
                'user_type' => 'admin',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'securityQuestionID' => 2,
                'email' => 'john.doe@example.com',
                'phoneNo' => '0112223333',
                'firstName' => 'John',
                'lastName' => 'Doe',
                'loyaltyPoints' => 500,
                'securityAnswer' => Hash::make('mike'),
                'password' => Hash::make('password123'),
                'user_type' => 'customer',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'securityQuestionID' => 3,
                'email' => 'jane.smith@example.com',
                'phoneNo' => '0123334444',
                'firstName' => 'Jane',
                'lastName' => 'Smith',
                'loyaltyPoints' => 750,
                'securityAnswer' => Hash::make('fluffy'),
                'password' => Hash::make('password123'),
                'user_type' => 'customer',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}