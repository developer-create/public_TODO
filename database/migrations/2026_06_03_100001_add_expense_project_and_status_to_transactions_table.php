<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('transactions', function (Blueprint $table) {
            if (! Schema::hasColumn('transactions', 'expense_project_id')) {
                $table->unsignedInteger('expense_project_id')->nullable()->after('expense_sub_category_id');
            }
            if (! Schema::hasColumn('transactions', 'expense_status')) {
                $table->string('expense_status', 20)->nullable()->after('expense_project_id');
            }
        });
    }

    public function down()
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn(['expense_project_id', 'expense_status']);
        });
    }
};
