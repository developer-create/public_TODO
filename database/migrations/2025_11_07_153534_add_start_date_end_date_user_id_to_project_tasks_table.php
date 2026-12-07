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
        if (! Schema::hasTable('project_tasks')) {
            return;
        }

        Schema::table('project_tasks', function (Blueprint $table) {
            if (! Schema::hasColumn('project_tasks', 'start_date')) {
                $table->date('start_date')->nullable()->after('remark');
            }
            if (! Schema::hasColumn('project_tasks', 'end_date')) {
                $table->date('end_date')->nullable()->after('start_date');
            }
            if (! Schema::hasColumn('project_tasks', 'user_id')) {
                $table->unsignedInteger('user_id')->nullable()->after('end_date');
                $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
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
        if (! Schema::hasTable('project_tasks')) {
            return;
        }

        Schema::table('project_tasks', function (Blueprint $table) {
            if (Schema::hasColumn('project_tasks', 'user_id')) {
                try {
                    $table->dropForeign(['user_id']);
                } catch (\Throwable $e) {
                    // Ignore if foreign key doesn't exist.
                }
            }
            $drop_columns = [];
            foreach (['start_date', 'end_date', 'user_id'] as $column) {
                if (Schema::hasColumn('project_tasks', $column)) {
                    $drop_columns[] = $column;
                }
            }
            if (! empty($drop_columns)) {
                $table->dropColumn($drop_columns);
            }
        });
    }
};
