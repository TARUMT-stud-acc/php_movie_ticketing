<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SecurityQuestionsTableSeeder extends Seeder
{
    public function run()
    {
        DB::table('security_questions')->insert([
            [
                'questionText' => 'What was your childhood nickname?',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'questionText' => 'What is the name of your favorite childhood friend?',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'questionText' => 'What was the name of your first pet?',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'questionText' => 'What street did you live on in third grade?',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'questionText' => 'What is your mother\'s maiden name?',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}