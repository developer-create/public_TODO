<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class ChangeTotalExperienceToStringOnCandidates extends Migration
{
    public function up()
    {
        DB::statement('ALTER TABLE `candidates` MODIFY `total_experience` VARCHAR(100) NULL');
    }

    public function down()
    {
        // Keep VARCHAR(100) to avoid truncating text experience values like "15 months" or "Fresher".
    }
}
