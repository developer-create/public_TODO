<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;

return new class extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('department_checklists')) {
            Schema::create('department_checklists', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('business_id')->index();
                $table->string('checklist_code', 32)->nullable()->index();
                $table->string('department', 30)->index(); // HR, Admin, Operations
                $table->unsignedInteger('task_no')->nullable();
                $table->string('title', 255);
                $table->string('module_name', 120)->nullable();
                $table->string('frequency', 30)->default('Monthly'); // Daily, Weekly, Monthly, As needed
                $table->unsignedTinyInteger('due_day')->nullable();
                $table->date('due_date')->nullable()->index();
                $table->string('period_key', 20)->nullable()->index(); // e.g., 2026-12
                $table->string('assignee_role', 120)->nullable();
                $table->unsignedInteger('assigned_role_id')->nullable();
                $table->unsignedInteger('assigned_user_id')->nullable()->index();
                $table->string('approver_role', 120)->nullable()->default('Director');
                $table->unsignedInteger('approver_user_id')->nullable()->index();
                $table->string('priority', 20)->default('Medium'); // High, Medium, Low
                $table->string('proof_required', 255)->nullable();
                $table->string('status', 30)->default('Pending')->index(); // Pending, In progress, Done
                $table->string('approval_status', 30)->default('Pending')->index(); // Pending, Approved, Rejected
                $table->text('approval_remarks')->nullable();
                $table->unsignedInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->decimal('headcount_or_count', 15, 2)->nullable();
                $table->decimal('amount', 15, 2)->nullable();
                $table->text('details_remarks')->nullable();
                $table->longText('proof_files')->nullable();
                $table->date('last_reminded_on')->nullable();
                $table->unsignedInteger('completed_by')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->unsignedInteger('created_by')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('department_checklist_users')) {
            Schema::create('department_checklist_users', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('department_checklist_id')->index();
                $table->unsignedInteger('user_id')->index();
                $table->timestamps();
                $table->unique(['department_checklist_id', 'user_id'], 'dept_chk_user_unique');
            });
        }

        if (! Schema::hasTable('department_checklist_logs')) {
            Schema::create('department_checklist_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('business_id')->index();
                $table->unsignedBigInteger('department_checklist_id')->index();
                $table->unsignedInteger('user_id')->nullable();
                $table->string('action', 60);
                $table->string('old_status', 30)->nullable();
                $table->string('new_status', 30)->nullable();
                $table->text('remarks')->nullable();
                $table->longText('meta')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('combined_monthly_reports')) {
            Schema::create('combined_monthly_reports', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('business_id')->index();
                $table->string('report_month', 7)->index(); // YYYY-MM
                $table->string('department', 30)->index(); // HR, Admin, Operations
                $table->string('particular_key', 80);
                $table->string('particular_label', 150);
                $table->unsignedInteger('sort_order')->default(0);
                $table->string('value_text', 255)->nullable();
                $table->decimal('numeric_value', 15, 2)->nullable();
                $table->text('remarks')->nullable();
                $table->unsignedInteger('updated_by')->nullable();
                $table->timestamps();
                $table->unique(['business_id', 'report_month', 'particular_key'], 'combined_monthly_unique_row');
            });
        }

        $permissions = [
            'dept_checklist.view',
            'dept_checklist.view_all',
            'dept_checklist.hr',
            'dept_checklist.admin',
            'dept_checklist.operations',
            'dept_checklist.create',
            'dept_checklist.update',
            'dept_checklist.delete',
            'dept_checklist.approve',
            'dept_checklist.combined_report',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }
    }

    public function down()
    {
        Schema::dropIfExists('combined_monthly_reports');
        Schema::dropIfExists('department_checklist_logs');
        Schema::dropIfExists('department_checklist_users');
        Schema::dropIfExists('department_checklists');
    }
};
