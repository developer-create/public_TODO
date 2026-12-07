<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('project_task_checklist_items')) {
            Schema::create('project_task_checklist_items', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('project_task_id')->index();
                $table->unsignedInteger('business_id')->nullable()->index();
                $table->text('title');
                $table->boolean('is_completed')->default(false);
                $table->unsignedInteger('sort_order')->default(0);
                $table->unsignedInteger('created_by')->nullable()->index();
                $table->timestamps();
            });

            return;
        }

        // Legacy live schema used: task_id, item_name, status
        if (! Schema::hasColumn('project_task_checklist_items', 'project_task_id')) {
            if (Schema::hasColumn('project_task_checklist_items', 'task_id')) {
                DB::statement('ALTER TABLE `project_task_checklist_items` CHANGE `task_id` `project_task_id` BIGINT UNSIGNED NOT NULL');
            } else {
                Schema::table('project_task_checklist_items', function (Blueprint $table) {
                    $table->unsignedBigInteger('project_task_id')->nullable()->index();
                });
            }
        }

        if (! Schema::hasColumn('project_task_checklist_items', 'title')) {
            if (Schema::hasColumn('project_task_checklist_items', 'item_name')) {
                DB::statement('ALTER TABLE `project_task_checklist_items` CHANGE `item_name` `title` TEXT NOT NULL');
            } else {
                Schema::table('project_task_checklist_items', function (Blueprint $table) {
                    $table->text('title')->nullable();
                });
            }
        }

        if (! Schema::hasColumn('project_task_checklist_items', 'is_completed')) {
            if (Schema::hasColumn('project_task_checklist_items', 'status')) {
                DB::statement('ALTER TABLE `project_task_checklist_items` CHANGE `status` `is_completed` TINYINT(1) NOT NULL DEFAULT 0');
            } else {
                Schema::table('project_task_checklist_items', function (Blueprint $table) {
                    $table->boolean('is_completed')->default(false);
                });
            }
        }

        Schema::table('project_task_checklist_items', function (Blueprint $table) {
            if (! Schema::hasColumn('project_task_checklist_items', 'business_id')) {
                $table->unsignedInteger('business_id')->nullable()->index();
            }

            if (! Schema::hasColumn('project_task_checklist_items', 'sort_order')) {
                $table->unsignedInteger('sort_order')->default(0);
            }

            if (! Schema::hasColumn('project_task_checklist_items', 'created_by')) {
                $table->unsignedInteger('created_by')->nullable()->index();
            }

            if (! Schema::hasColumn('project_task_checklist_items', 'created_at')) {
                $table->timestamps();
            } elseif (! Schema::hasColumn('project_task_checklist_items', 'updated_at')) {
                $table->timestamp('updated_at')->nullable();
            }
        });

        // Backfill business_id from linked project task where possible.
        if (Schema::hasColumn('project_task_checklist_items', 'business_id')
            && Schema::hasColumn('project_tasks', 'project_checklist_id')
            && Schema::hasColumn('project_checklists', 'business_id')) {
            DB::statement('
                UPDATE project_task_checklist_items pci
                INNER JOIN project_tasks pt ON pt.id = pci.project_task_id
                INNER JOIN project_checklists pc ON pc.id = pt.project_checklist_id
                SET pci.business_id = pc.business_id
                WHERE pci.business_id IS NULL
            ');
        }
    }

    public function down()
    {
        // Non-destructive fix migration.
    }
};
