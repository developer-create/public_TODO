<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;

return new class extends Migration
{
    public function up(): void
    {
        $this->migratePermissionName();

        if (Schema::hasTable('role_checklists') && ! Schema::hasTable('employee_reports')) {
            Schema::rename('role_checklists', 'employee_reports');
        }

        if (Schema::hasTable('role_checklist_points') && ! Schema::hasTable('employee_report_points')) {
            Schema::rename('role_checklist_points', 'employee_report_points');
        }

        if (Schema::hasTable('employee_report_points') && Schema::hasColumn('employee_report_points', 'role_checklist_id')) {
            $this->dropForeignIfExists('employee_report_points', 'role_checklist_points_role_checklist_id_foreign');
            $this->renameColumnCompat('employee_report_points', 'role_checklist_id', 'employee_report_id', 'INT UNSIGNED NOT NULL');
            Schema::table('employee_report_points', function (Blueprint $table) {
                $table->foreign('employee_report_id')
                    ->references('id')
                    ->on('employee_reports')
                    ->cascadeOnDelete();
            });
        }

        if (Schema::hasTable('employee_daily_reports') && Schema::hasColumn('employee_daily_reports', 'role_checklist_id')) {
            $this->dropForeignIfExists('employee_daily_reports', 'employee_daily_reports_role_checklist_id_foreign');
            $this->renameColumnCompat('employee_daily_reports', 'role_checklist_id', 'employee_report_id', 'INT UNSIGNED NOT NULL');
            Schema::table('employee_daily_reports', function (Blueprint $table) {
                $table->foreign('employee_report_id')
                    ->references('id')
                    ->on('employee_reports')
                    ->restrictOnDelete();
            });
        }

        if (Schema::hasTable('employee_daily_report_items') && Schema::hasColumn('employee_daily_report_items', 'role_checklist_point_id')) {
            $this->dropForeignIfExists('employee_daily_report_items', 'employee_daily_report_items_role_checklist_point_id_foreign');
            $this->renameColumnCompat('employee_daily_report_items', 'role_checklist_point_id', 'employee_report_point_id', 'INT UNSIGNED NOT NULL');
            if (! $this->foreignKeyExists('employee_daily_report_items', 'employee_daily_report_items_employee_report_point_id_foreign')) {
                Schema::table('employee_daily_report_items', function (Blueprint $table) {
                    $table->foreign('employee_report_point_id', 'employee_daily_report_items_employee_report_point_id_foreign')
                        ->references('id')
                        ->on('employee_report_points')
                        ->restrictOnDelete();
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('employee_daily_report_items') && Schema::hasColumn('employee_daily_report_items', 'employee_report_point_id')) {
            Schema::table('employee_daily_report_items', function (Blueprint $table) {
                $table->dropForeign(['employee_report_point_id']);
                $table->dropIndex('edr_items_report_point_idx');
            });
            Schema::table('employee_daily_report_items', function (Blueprint $table) {
                $table->renameColumn('employee_report_point_id', 'role_checklist_point_id');
            });
            Schema::table('employee_daily_report_items', function (Blueprint $table) {
                $table->foreign('role_checklist_point_id')
                    ->references('id')
                    ->on('role_checklist_points')
                    ->restrictOnDelete();
                $table->index(['employee_daily_report_id', 'role_checklist_point_id'], 'edr_items_report_point_idx');
            });
        }

        if (Schema::hasTable('employee_daily_reports') && Schema::hasColumn('employee_daily_reports', 'employee_report_id')) {
            Schema::table('employee_daily_reports', function (Blueprint $table) {
                $table->dropForeign(['employee_report_id']);
            });
            Schema::table('employee_daily_reports', function (Blueprint $table) {
                $table->renameColumn('employee_report_id', 'role_checklist_id');
            });
            Schema::table('employee_daily_reports', function (Blueprint $table) {
                $table->foreign('role_checklist_id')
                    ->references('id')
                    ->on('role_checklists')
                    ->restrictOnDelete();
            });
        }

        if (Schema::hasTable('employee_report_points') && Schema::hasColumn('employee_report_points', 'employee_report_id')) {
            Schema::table('employee_report_points', function (Blueprint $table) {
                $table->dropForeign(['employee_report_id']);
            });
            Schema::table('employee_report_points', function (Blueprint $table) {
                $table->renameColumn('employee_report_id', 'role_checklist_id');
            });
            Schema::table('employee_report_points', function (Blueprint $table) {
                $table->foreign('role_checklist_id')
                    ->references('id')
                    ->on('role_checklists')
                    ->cascadeOnDelete();
            });
        }

        if (Schema::hasTable('employee_report_points') && ! Schema::hasTable('role_checklist_points')) {
            Schema::rename('employee_report_points', 'role_checklist_points');
        }

        if (Schema::hasTable('employee_reports') && ! Schema::hasTable('role_checklists')) {
            Schema::rename('employee_reports', 'role_checklists');
        }

        $new = Permission::where('name', 'employee_report.access')->where('guard_name', 'web')->first();
        if ($new) {
            $new->update(['name' => 'role_checklist.access']);
        }
    }

    private function migratePermissionName(): void
    {
        $old = Permission::where('name', 'role_checklist.access')->where('guard_name', 'web')->first();
        if (! $old) {
            Permission::firstOrCreate(
                ['name' => 'employee_report.access', 'guard_name' => 'web'],
                ['name' => 'employee_report.access', 'guard_name' => 'web']
            );

            return;
        }

        $existing = Permission::where('name', 'employee_report.access')->where('guard_name', 'web')->first();
        if ($existing && $existing->id !== $old->id) {
            DB::table('model_has_permissions')->where('permission_id', $old->id)->update(['permission_id' => $existing->id]);
            DB::table('role_has_permissions')->where('permission_id', $old->id)->update(['permission_id' => $existing->id]);
            $old->delete();
        } else {
            $old->update(['name' => 'employee_report.access']);
        }

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }

    private function dropForeignIfExists(string $table, string $constraint): void
    {
        $exists = DB::selectOne(
            'SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = ?',
            [$table, $constraint, 'FOREIGN KEY']
        );

        if ($exists) {
            DB::statement("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$constraint}`");
        }
    }

    private function renameColumnCompat(string $table, string $from, string $to, string $definition): void
    {
        DB::statement("ALTER TABLE `{$table}` CHANGE `{$from}` `{$to}` {$definition}");
    }

    private function foreignKeyExists(string $table, string $constraint): bool
    {
        return (bool) DB::selectOne(
            'SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = ?',
            [$table, $constraint, 'FOREIGN KEY']
        );
    }
};
