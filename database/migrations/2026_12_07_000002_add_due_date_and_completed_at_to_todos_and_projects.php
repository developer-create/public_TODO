<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDueDateAndCompletedAtToTodosAndProjects extends Migration
{
    public function up()
    {
        if (Schema::hasTable('essentials_to_dos')) {
            Schema::table('essentials_to_dos', function (Blueprint $table) {
                if (! Schema::hasColumn('essentials_to_dos', 'due_date')) {
                    $table->date('due_date')->nullable()->after('end_date');
                }
                if (! Schema::hasColumn('essentials_to_dos', 'completed_at')) {
                    $table->timestamp('completed_at')->nullable()->after('status');
                }
            });
        }

        if (Schema::hasTable('project_checklists')) {
            Schema::table('project_checklists', function (Blueprint $table) {
                if (! Schema::hasColumn('project_checklists', 'due_date')) {
                    $table->date('due_date')->nullable()->after('end_date');
                }
                if (! Schema::hasColumn('project_checklists', 'completed_at')) {
                    $table->timestamp('completed_at')->nullable()->after('manual_status');
                }
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('essentials_to_dos')) {
            Schema::table('essentials_to_dos', function (Blueprint $table) {
                if (Schema::hasColumn('essentials_to_dos', 'due_date')) {
                    $table->dropColumn('due_date');
                }
                if (Schema::hasColumn('essentials_to_dos', 'completed_at')) {
                    $table->dropColumn('completed_at');
                }
            });
        }

        if (Schema::hasTable('project_checklists')) {
            Schema::table('project_checklists', function (Blueprint $table) {
                if (Schema::hasColumn('project_checklists', 'due_date')) {
                    $table->dropColumn('due_date');
                }
                if (Schema::hasColumn('project_checklists', 'completed_at')) {
                    $table->dropColumn('completed_at');
                }
            });
        }
    }
}
