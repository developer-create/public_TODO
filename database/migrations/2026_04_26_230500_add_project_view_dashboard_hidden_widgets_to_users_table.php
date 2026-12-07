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
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'project_view_dashboard_hidden_widgets')) {
                $table->text('project_view_dashboard_hidden_widgets')->nullable()->after('project_dashboard_hidden_widgets');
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
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'project_view_dashboard_hidden_widgets')) {
                $table->dropColumn('project_view_dashboard_hidden_widgets');
            }
        });
    }
};
