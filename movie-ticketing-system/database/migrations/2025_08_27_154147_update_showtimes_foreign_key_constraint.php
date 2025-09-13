<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class UpdateShowtimesForeignKeyConstraint extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // First, find and drop the existing foreign key constraint
        $constraintName = DB::select("
            SELECT CONSTRAINT_NAME 
            FROM information_schema.KEY_COLUMN_USAGE 
            WHERE TABLE_NAME = 'showtimes' 
              AND COLUMN_NAME = 'movieID' 
              AND REFERENCED_TABLE_NAME = 'movies'
        ");

        if (!empty($constraintName)) {
            $constraint = $constraintName[0]->CONSTRAINT_NAME;
            DB::statement("ALTER TABLE showtimes DROP FOREIGN KEY {$constraint}");
        }

        // Re-add the foreign key constraint with CASCADE DELETE
        DB::statement("
            ALTER TABLE showtimes 
            ADD CONSTRAINT showtimes_movieid_foreign 
            FOREIGN KEY (movieID) REFERENCES movies(movieID) 
            ON DELETE CASCADE
        ");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Drop the cascade constraint
        DB::statement("ALTER TABLE showtimes DROP FOREIGN KEY showtimes_movieid_foreign");

        // Re-add the original constraint without cascade
        DB::statement("
            ALTER TABLE showtimes 
            ADD CONSTRAINT showtimes_movieid_foreign 
            FOREIGN KEY (movieID) REFERENCES movies(movieID)
        ");
    }
}