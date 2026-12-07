<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('essentials_attendance_breaks')) {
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

            return;
        }

        if (! Schema::hasColumn('essentials_attendance_breaks', 'id')) {
            Schema::table('essentials_attendance_breaks', function (Blueprint $table) {
                $table->increments('id')->first();
            });

            return;
        }

        $idColumn = collect(DB::select("SHOW COLUMNS FROM `essentials_attendance_breaks` WHERE Field = 'id'"))->first();
        $hasAutoIncrement = $idColumn && stripos((string) ($idColumn->Extra ?? ''), 'auto_increment') !== false;

        if ($hasAutoIncrement) {
            return;
        }

        $maxId = (int) DB::table('essentials_attendance_breaks')->where('id', '>', 0)->max('id');
        $zeroRows = (int) DB::table('essentials_attendance_breaks')->where('id', 0)->count();

        if ($zeroRows > 0) {
            DB::unprepared('SET @next_break_id = '.$maxId);
            DB::statement(
                'UPDATE `essentials_attendance_breaks`
                SET `id` = (@next_break_id := @next_break_id + 1)
                WHERE `id` = 0
                ORDER BY `break_start` ASC, `created_at` ASC, `essentials_attendance_id` ASC'
            );
            $maxId = (int) DB::table('essentials_attendance_breaks')->max('id');
        }

        DB::statement(
            'ALTER TABLE `essentials_attendance_breaks`
            MODIFY `id` INT UNSIGNED NOT NULL AUTO_INCREMENT'
        );

        $nextId = max(1, $maxId + 1);
        DB::statement('ALTER TABLE `essentials_attendance_breaks` AUTO_INCREMENT = '.$nextId);
    }

    public function down(): void
    {
        // Non-destructive fix migration.
    }
};
