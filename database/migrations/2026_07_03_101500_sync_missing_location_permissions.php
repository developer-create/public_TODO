<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

return new class extends Migration
{
    public function up()
    {
        Permission::firstOrCreate(
            ['name' => 'access_all_locations', 'guard_name' => 'web'],
            ['name' => 'access_all_locations', 'guard_name' => 'web']
        );

        $location_ids = DB::table('business_locations')->pluck('id');

        foreach ($location_ids as $location_id) {
            Permission::firstOrCreate(
                ['name' => 'location.'.$location_id, 'guard_name' => 'web'],
                ['name' => 'location.'.$location_id, 'guard_name' => 'web']
            );
        }
    }

    public function down()
    {
        // Do not delete permissions on rollback — they may already be in use.
    }
};
