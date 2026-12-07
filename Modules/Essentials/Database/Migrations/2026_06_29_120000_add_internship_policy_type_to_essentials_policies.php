<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('essentials_policies')) {
            return;
        }

        DB::statement("ALTER TABLE `essentials_policies` MODIFY COLUMN `policy_type` ENUM('company_policy', 'hr_policy', 'leave_policy', 'posh_policy', 'internship_policy', 'nda_policy') NOT NULL");
    }

    public function down()
    {
        if (! Schema::hasTable('essentials_policies')) {
            return;
        }

        DB::statement("ALTER TABLE `essentials_policies` MODIFY COLUMN `policy_type` ENUM('company_policy', 'hr_policy', 'leave_policy', 'posh_policy', 'nda_policy') NOT NULL");
    }
};
