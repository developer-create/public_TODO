<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UpdatePolicyTypeOnEssentialsPoliciesTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('essentials_policies') && Schema::hasColumn('essentials_policies', 'policy_type')) {
            DB::statement('ALTER TABLE `essentials_policies` MODIFY `policy_type` VARCHAR(100) NOT NULL');

            DB::table('essentials_policies')
                ->where('policy_type', '')
                ->where('title', 'Internship Policy')
                ->update(['policy_type' => 'internship_policy']);
        }
    }

    public function down()
    {
        // Keep VARCHAR(100) so non-legacy policy types like internship_policy are preserved safely.
    }
}
