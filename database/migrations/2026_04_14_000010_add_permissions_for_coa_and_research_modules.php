<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;

return new class extends Migration
{
    public function up()
    {
        $permissions = [
            'certificate_of_analysis.view_all',
            'certificate_of_analysis.view_own',
            'research_paper_review.view_all',
            'research_paper_review.view_own',
        ];

        foreach ($permissions as $name) {
            Permission::firstOrCreate(
                ['name' => $name, 'guard_name' => 'web'],
                ['name' => $name, 'guard_name' => 'web']
            );
        }
    }

    public function down()
    {
        $permissions = [
            'certificate_of_analysis.view_all',
            'certificate_of_analysis.view_own',
            'research_paper_review.view_all',
            'research_paper_review.view_own',
        ];

        Permission::whereIn('name', $permissions)->delete();
    }
};
