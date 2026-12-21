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
        if (! Schema::hasColumn('accounts', 'is_admin_only')) {
            Schema::table('accounts', function (Blueprint $table) {
                $table->boolean('is_admin_only')->default(false)->after('is_closed');
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasColumn('accounts', 'is_admin_only')) {
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropColumn('is_admin_only');
            });
        }
    }
};
