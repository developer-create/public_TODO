<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (! Schema::hasTable('essentials_performance')) {
            return;
        }

        Schema::table('essentials_performance', function (Blueprint $table) {
            if (! Schema::hasColumn('essentials_performance', 'attendance_comments')) {
                $table->text('attendance_comments')->nullable()->after('overall_score');
            }
            if (! Schema::hasColumn('essentials_performance', 'task_comments')) {
                $table->text('task_comments')->nullable()->after('attendance_comments');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (! Schema::hasTable('essentials_performance')) {
            return;
        }

        Schema::table('essentials_performance', function (Blueprint $table) {
            $drop_columns = [];
            foreach (['attendance_comments', 'task_comments'] as $column) {
                if (Schema::hasColumn('essentials_performance', $column)) {
                    $drop_columns[] = $column;
                }
            }
            if (! empty($drop_columns)) {
                $table->dropColumn($drop_columns);
            }
        });
    }
};


