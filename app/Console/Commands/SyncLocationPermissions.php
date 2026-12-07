<?php

namespace App\Console\Commands;

use App\BusinessLocation;
use App\Utils\Util;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Permission;

class SyncLocationPermissions extends Command
{
    protected $signature = 'permissions:sync-locations {business_id?}';

    protected $description = 'Create missing location.* and access_all_locations permissions';

    public function handle()
    {
        $business_id = $this->argument('business_id');

        if ($business_id) {
            (new Util())->syncBusinessLocationPermissions((int) $business_id);
            $count = BusinessLocation::where('business_id', $business_id)->count();
            $this->info("Synced permissions for business {$business_id} ({$count} locations).");
        } else {
            Permission::firstOrCreate(
                ['name' => 'access_all_locations', 'guard_name' => 'web'],
                ['name' => 'access_all_locations', 'guard_name' => 'web']
            );

            $location_ids = BusinessLocation::pluck('id');
            $created = 0;

            foreach ($location_ids as $location_id) {
                $permission = Permission::firstOrCreate(
                    ['name' => 'location.'.$location_id, 'guard_name' => 'web'],
                    ['name' => 'location.'.$location_id, 'guard_name' => 'web']
                );
                if ($permission->wasRecentlyCreated) {
                    $created++;
                }
            }

            $this->info('Synced all business locations. New permissions created: '.$created);
        }

        return self::SUCCESS;
    }
}
