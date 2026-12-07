<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddManufacturingModuleIndexing extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasColumn('transactions', 'mfg_parent_production_purchase_id')) {
            try {
                Schema::table('transactions', function (Blueprint $table) {
                    $table->index('mfg_parent_production_purchase_id');
                });
            } catch (\Throwable $e) {
                // Index may already exist on databases synced outside migrations.
            }
        }

        if (Schema::hasTable('mfg_recipe_ingredients')) {
            try {
                Schema::table('mfg_recipe_ingredients', function (Blueprint $table) {
                    $table->index('mfg_recipe_id');
                    $table->index('variation_id');
                    $table->index('sub_unit_id');
                });
            } catch (\Throwable $e) {
                // Indexes may already exist on databases synced outside migrations.
            }
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
    }
}
