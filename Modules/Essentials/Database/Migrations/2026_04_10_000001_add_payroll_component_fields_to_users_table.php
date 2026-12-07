<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPayrollComponentFieldsToUsersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $components = ['esic', 'pf', 'insurance', 'loan', 'other'];
            foreach ($components as $component) {
                $type_col = 'essentials_'.$component.'_type';
                $value_col = 'essentials_'.$component.'_value';

                if (! Schema::hasColumn('users', $type_col)) {
                    $table->string($type_col, 20)->default('fixed');
                }
                if (! Schema::hasColumn('users', $value_col)) {
                    $table->decimal($value_col, 22, 4)->default(0);
                }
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
            $components = ['esic', 'pf', 'insurance', 'loan', 'other'];
            foreach ($components as $component) {
                $type_col = 'essentials_'.$component.'_type';
                $value_col = 'essentials_'.$component.'_value';
                if (Schema::hasColumn('users', $type_col)) {
                    $table->dropColumn($type_col);
                }
                if (Schema::hasColumn('users', $value_col)) {
                    $table->dropColumn($value_col);
                }
            }
        });
    }
}
