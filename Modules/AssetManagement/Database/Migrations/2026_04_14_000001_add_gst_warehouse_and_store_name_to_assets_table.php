<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddGstWarehouseAndStoreNameToAssetsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('assets', function (Blueprint $table) {
            $afterColumn = Schema::hasColumn('assets', 'document')
                ? 'document'
                : 'description';

            if (Schema::hasColumn('assets', 'gst')) {
                $afterColumn = 'gst';
            }

            if (Schema::hasColumn('assets', 'warehouse')) {
                $afterColumn = 'warehouse';
            }

            if (! Schema::hasColumn('assets', 'gst')) {
                $table->string('gst')->nullable()->after($afterColumn);
                $afterColumn = 'gst';
            }

            if (! Schema::hasColumn('assets', 'warehouse')) {
                $table->string('warehouse')->nullable()->after($afterColumn);
                $afterColumn = 'warehouse';
            }

            if (! Schema::hasColumn('assets', 'store_name')) {
                $table->string('store_name')->nullable()->after($afterColumn);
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
            $columns = [];

            if (Schema::hasColumn('assets', 'store_name')) {
                $columns[] = 'store_name';
            }

            if (Schema::hasColumn('assets', 'warehouse')) {
                $columns[] = 'warehouse';
            }

            if (Schema::hasColumn('assets', 'gst')) {
                $columns[] = 'gst';
            }

            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
}
