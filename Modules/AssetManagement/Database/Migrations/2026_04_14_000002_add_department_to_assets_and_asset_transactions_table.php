<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDepartmentToAssetsAndAssetTransactionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('assets', function (Blueprint $table) {
            if (! Schema::hasColumn('assets', 'department')) {
                $table->string('department')->nullable()->after('store_name');
            }
        });

        Schema::table('asset_transactions', function (Blueprint $table) {
            if (! Schema::hasColumn('asset_transactions', 'department')) {
                $table->string('department')->nullable()->after('reason');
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
        Schema::table('assets', function (Blueprint $table) {
            if (Schema::hasColumn('assets', 'department')) {
                $table->dropColumn('department');
            }
        });

        Schema::table('asset_transactions', function (Blueprint $table) {
            if (Schema::hasColumn('asset_transactions', 'department')) {
                $table->dropColumn('department');
            }
        });
    }
}
