<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function addIndexIfMissing(string $table, string $indexName, array $columns): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }
        foreach ($columns as $col) {
            if (! Schema::hasColumn($table, $col)) {
                return;
            }
        }
        $existing = DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName]);
        if (! empty($existing)) {
            return;
        }
        $colSql = implode(', ', array_map(fn ($c) => "`{$c}`", $columns));
        DB::statement("ALTER TABLE `{$table}` ADD INDEX `{$indexName}` ({$colSql})");
    }

    private function dropIndexIfExists(string $table, string $indexName): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }
        $existing = DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName]);
        if (! empty($existing)) {
            DB::statement("ALTER TABLE `{$table}` DROP INDEX `{$indexName}`");
        }
    }

    public function up(): void
    {
        // To-Do pivot table (24k+ rows had zero indexes)
        $this->addIndexIfMissing('essentials_todos_users', 'idx_etu_todo_user', ['todo_id', 'user_id']);
        $this->addIndexIfMissing('essentials_todos_users', 'idx_etu_user_todo', ['user_id', 'todo_id']);

        // To-Do main table (23k+ rows)
        $this->addIndexIfMissing('essentials_to_dos', 'idx_etd_bus_status_date', ['business_id', 'status', 'date']);
        $this->addIndexIfMissing('essentials_to_dos', 'idx_etd_bus_date', ['business_id', 'date']);
        $this->addIndexIfMissing('essentials_to_dos', 'idx_etd_bus_created', ['business_id', 'created_at']);

        // Team Chat messages & recipients (polled on every page load)
        $this->addIndexIfMissing('essentials_message_recipients', 'idx_emr_user_read_msg', ['user_id', 'is_read', 'message_id']);
        $this->addIndexIfMissing('essentials_messages', 'idx_em_bus_type_created', ['business_id', 'message_type', 'created_at']);
        $this->addIndexIfMissing('essentials_messages', 'idx_em_bus_group_created', ['business_id', 'group_id', 'created_at']);

        // Attendance breaks (correlated subquery per row on attendance page)
        $this->addIndexIfMissing('essentials_attendance_breaks', 'idx_eab_att_id', ['essentials_attendance_id']);
        $this->addIndexIfMissing('essentials_attendance_breaks', 'idx_eab_user_end', ['user_id', 'break_end']);

        // Project tasks & project user assignments (5.8k+ rows)
        $this->addIndexIfMissing('project_tasks', 'idx_pt_proj_status', ['project_checklist_id', 'status']);
        $this->addIndexIfMissing('project_tasks', 'idx_pt_user_status', ['user_id', 'status']);
        $this->addIndexIfMissing('project_tasks', 'idx_pt_status_review', ['status', 'review_status']);
        $this->addIndexIfMissing('project_checklist_user', 'idx_pcu_proj_user', ['project_checklist_id', 'user_id']);
        $this->addIndexIfMissing('project_checklist_user', 'idx_pcu_user_proj', ['user_id', 'project_checklist_id']);

        // Notifications (6.7k+ rows)
        $this->addIndexIfMissing('notifications', 'idx_notif_user_read_created', ['notifiable_type', 'notifiable_id', 'read_at', 'created_at']);

        // Sessions table
        $this->addIndexIfMissing('sessions', 'idx_sessions_user', ['user_id']);
        $this->addIndexIfMissing('sessions', 'idx_sessions_activity', ['last_activity']);
    }

    public function down(): void
    {
        $this->dropIndexIfExists('essentials_todos_users', 'idx_etu_todo_user');
        $this->dropIndexIfExists('essentials_todos_users', 'idx_etu_user_todo');
        $this->dropIndexIfExists('essentials_to_dos', 'idx_etd_bus_status_date');
        $this->dropIndexIfExists('essentials_to_dos', 'idx_etd_bus_date');
        $this->dropIndexIfExists('essentials_to_dos', 'idx_etd_bus_created');
        $this->dropIndexIfExists('essentials_message_recipients', 'idx_emr_user_read_msg');
        $this->dropIndexIfExists('essentials_messages', 'idx_em_bus_type_created');
        $this->dropIndexIfExists('essentials_messages', 'idx_em_bus_group_created');
        $this->dropIndexIfExists('essentials_attendance_breaks', 'idx_eab_att_id');
        $this->dropIndexIfExists('essentials_attendance_breaks', 'idx_eab_user_end');
        $this->dropIndexIfExists('project_tasks', 'idx_pt_proj_status');
        $this->dropIndexIfExists('project_tasks', 'idx_pt_user_status');
        $this->dropIndexIfExists('project_tasks', 'idx_pt_status_review');
        $this->dropIndexIfExists('project_checklist_user', 'idx_pcu_proj_user');
        $this->dropIndexIfExists('project_checklist_user', 'idx_pcu_user_proj');
        $this->dropIndexIfExists('notifications', 'idx_notif_user_read_created');
        $this->dropIndexIfExists('sessions', 'idx_sessions_user');
        $this->dropIndexIfExists('sessions', 'idx_sessions_activity');
    }
};
