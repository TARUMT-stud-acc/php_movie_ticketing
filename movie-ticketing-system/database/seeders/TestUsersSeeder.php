<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class TestUsersSeeder extends Seeder
{
    public function run()
    {
        // First, ensure we have a security question
        $securityQuestionId = DB::table('security_questions')->insertGetId([
            'questionText' => 'What is your favorite color?',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Create test customer account
        DB::table('users')->insert([
            'securityQuestionID' => $securityQuestionId,
            'email' => 'customer@test.com',
            'phoneNo' => '0123456789',
            'firstName' => 'Test',
            'lastName' => 'Customer',
            'loyaltyPoints' => 0,
            'securityAnswer' => 'blue',
            'password' => Hash::make('password123'),
            'name' => 'Test Customer',
            'phone' => '0123456789',
            'user_type' => 'customer',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Create test admin account
        DB::table('users')->insert([
            'securityQuestionID' => $securityQuestionId,
            'email' => 'admin@test.com',
            'phoneNo' => '0123456788',
            'firstName' => 'Test',
            'lastName' => 'Admin',
            'loyaltyPoints' => 0,
            'securityAnswer' => 'red',
            'password' => Hash::make('admin123'),
            'name' => 'Test Admin',
            'phone' => '0123456788',
            'user_type' => 'admin',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        echo "Test accounts created successfully!\n";
        echo "Customer: customer@test.com / password123\n";
        echo "Admin: admin@test.com / admin123\n";
    }
}