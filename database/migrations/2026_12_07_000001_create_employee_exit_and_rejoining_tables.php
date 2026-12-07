<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEmployeeExitAndRejoiningTables extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('employee_exits')) {
            Schema::create('employee_exits', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('business_id')->index();
                $table->unsignedInteger('user_id')->index();
                $table->string('separation_type', 100)->nullable();
                $table->date('date_of_resignation')->nullable();
                $table->string('reason_for_leaving', 150)->nullable();
                $table->integer('notice_period_days')->nullable();
                $table->date('last_working_day')->nullable();
                $table->string('resignation_letter_path', 500)->nullable();

                // 2. Exit Clearance (JSON: hr, accounts, admin, it, stores, reporting_manager)
                $table->json('clearance_data')->nullable();

                // 3. Full & Final Settlement
                $table->decimal('pending_salary', 12, 2)->default(0);
                $table->decimal('leave_encashment', 12, 2)->default(0);
                $table->decimal('other_payments', 12, 2)->default(0);
                $table->decimal('deductions_recoveries', 12, 2)->default(0);
                $table->decimal('net_fnf_amount', 12, 2)->default(0);
                $table->string('fnf_payment_status', 50)->default('Pending');
                $table->date('fnf_payment_date')->nullable();

                // 4. Exit Documents (JSON: resignation_acceptance, no_dues, fnf_statement, relieving_letter, experience_letter)
                $table->json('exit_documents')->nullable();

                // 5. Final Exit Status
                $table->string('exit_interview', 50)->default('Pending');
                $table->string('company_assets_returned', 50)->default('No');
                $table->string('official_email_deactivated', 50)->default('No');
                $table->string('hrms_access_deactivated', 50)->default('No');
                $table->string('final_exit_status', 50)->default('Initiated');
                $table->date('exit_closure_date')->nullable();
                $table->text('hr_remarks')->nullable();

                $table->unsignedInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('employee_rejoinings')) {
            Schema::create('employee_rejoinings', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('business_id')->index();
                $table->unsignedInteger('user_id')->index();
                $table->date('previous_exit_date')->nullable();
                $table->date('rejoining_date')->nullable();
                $table->string('rejoining_type', 100)->nullable();
                $table->string('previous_employee_ref', 150)->nullable();
                $table->string('rejoining_department', 150)->nullable();
                $table->string('rejoining_designation', 150)->nullable();
                $table->decimal('offered_ctc', 12, 2)->nullable();
                $table->string('rejoining_status', 50)->default('Pending');
                $table->string('reactivate_hrms_access', 20)->default('No');
                $table->string('rejoining_letter_path', 500)->nullable();
                $table->text('hr_remarks')->nullable();
                $table->unsignedInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('employee_rejoinings');
        Schema::dropIfExists('employee_exits');
    }
}
