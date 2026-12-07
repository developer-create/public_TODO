<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateIngredientGroupsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (! Schema::hasTable('mfg_ingredient_groups')) {
            Schema::create('mfg_ingredient_groups', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name');
                $table->integer('business_id');
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('mfg_recipe_ingredients') && ! Schema::hasColumn('mfg_recipe_ingredients', 'mfg_ingredient_group_id')) {
            Schema::table('mfg_recipe_ingredients', function (Blueprint $table) {
                if (Schema::hasColumn('mfg_recipe_ingredients', 'variation_id')) {
                    $table->integer('mfg_ingredient_group_id')->nullable()->after('variation_id');
                } else {
                    $table->integer('mfg_ingredient_group_id')->nullable();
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
        Schema::dropIfExists('ingredient_groups');
    }
}
