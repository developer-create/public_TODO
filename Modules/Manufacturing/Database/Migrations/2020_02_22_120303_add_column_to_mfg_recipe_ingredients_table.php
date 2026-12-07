<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddColumnToMfgRecipeIngredientsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('mfg_recipe_ingredients') && ! Schema::hasColumn('mfg_recipe_ingredients', 'sort_order')) {
            Schema::table('mfg_recipe_ingredients', function (Blueprint $table) {
                if (Schema::hasColumn('mfg_recipe_ingredients', 'sub_unit_id')) {
                    $table->integer('sort_order')->nullable()->after('sub_unit_id');
                } else {
                    $table->integer('sort_order')->nullable();
                }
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
        //
    }
}
