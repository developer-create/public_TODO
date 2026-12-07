<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddIngredientWastePercentColumns extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('mfg_recipe_ingredients') && ! Schema::hasColumn('mfg_recipe_ingredients', 'waste_percent')) {
            Schema::table('mfg_recipe_ingredients', function (Blueprint $table) {
                if (Schema::hasColumn('mfg_recipe_ingredients', 'quantity')) {
                    $table->decimal('waste_percent', 22, 4)->default(0)->after('quantity');
                } else {
                    $table->decimal('waste_percent', 22, 4)->default(0);
                }
            });
        }

        if (! Schema::hasColumn('transaction_sell_lines', 'mfg_waste_percent')) {
            Schema::table('transaction_sell_lines', function (Blueprint $table) {
                $table->decimal('mfg_waste_percent', 22, 4)->default(0)->after('quantity');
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
    }
}
