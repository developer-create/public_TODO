<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('department_checklists') && ! Schema::hasColumn('department_checklists', 'proof_link')) {
            Schema::table('department_checklists', function (Blueprint $table) {
                $table->text('proof_link')->nullable()->after('proof_required');
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('department_checklists') && Schema::hasColumn('department_checklists', 'proof_link')) {
            Schema::table('department_checklists', function (Blueprint $table) {
                $table->dropColumn('proof_link');
            });
        }
    }
};
