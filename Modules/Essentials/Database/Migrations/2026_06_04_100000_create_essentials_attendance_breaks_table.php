<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('essentials_attendance_breaks')) {
            return;
        }

        Schema::create('essentials_attendance_breaks', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('essentials_attendance_id');
            $table->unsignedInteger('business_id');
            $table->unsignedInteger('user_id');
            $table->dateTime('break_start');
            $table->dateTime('break_end')->nullable();
            $table->text('reason')->nullable();
            $table->unsignedInteger('started_by')->nullable();
            $table->unsignedInteger('ended_by')->nullable();
            $table->timestamps();

            $table->index(['essentials_attendance_id', 'break_end'], 'ea_breaks_att_id_end_idx');
            $table->index(['user_id', 'break_start'], 'ea_breaks_user_start_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('essentials_attendance_breaks');
    }
};
