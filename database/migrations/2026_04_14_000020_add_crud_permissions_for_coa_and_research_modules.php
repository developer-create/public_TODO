<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;

return new class extends Migration
{
    public function up()
    {
        $permissions = [
            'certificate_of_analysis.create',
            'certificate_of_analysis.edit_all',
            'certificate_of_analysis.edit_own',
            'certificate_of_analysis.delete_all',
            'certificate_of_analysis.delete_own',
            'research_paper_review.create',
            'research_paper_review.edit_all',
            'research_paper_review.edit_own',
            'research_paper_review.delete_all',
            'research_paper_review.delete_own',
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
            'certificate_of_analysis.create',
            'certificate_of_analysis.edit_all',
            'certificate_of_analysis.edit_own',
            'certificate_of_analysis.delete_all',
            'certificate_of_analysis.delete_own',
            'research_paper_review.create',
            'research_paper_review.edit_all',
            'research_paper_review.edit_own',
            'research_paper_review.delete_all',
            'research_paper_review.delete_own',
        ];

        Permission::whereIn('name', $permissions)->delete();
    }
};
