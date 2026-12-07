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
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'amazon_price')) {
                $table->decimal('amazon_price', 22, 4)->nullable()->after('product_custom_field20');
            }
            if (! Schema::hasColumn('products', 'meesho_price')) {
                $table->decimal('meesho_price', 22, 4)->nullable()->after('amazon_price');
            }
            if (! Schema::hasColumn('products', 'flipkart_price')) {
                $table->decimal('flipkart_price', 22, 4)->nullable()->after('meesho_price');
            }
            if (! Schema::hasColumn('products', 'other_platform_price')) {
                $table->decimal('other_platform_price', 22, 4)->nullable()->after('flipkart_price');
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
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'other_platform_price')) {
                $table->dropColumn('other_platform_price');
            }
            if (Schema::hasColumn('products', 'flipkart_price')) {
                $table->dropColumn('flipkart_price');
            }
            if (Schema::hasColumn('products', 'meesho_price')) {
                $table->dropColumn('meesho_price');
            }
            if (Schema::hasColumn('products', 'amazon_price')) {
                $table->dropColumn('amazon_price');
            }
        });
    }
};

