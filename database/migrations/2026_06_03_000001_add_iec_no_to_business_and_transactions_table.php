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
        if (! Schema::hasColumn('business', 'iec_no')) {
            Schema::table('business', function (Blueprint $table) {
                $table->string('iec_no', 100)->nullable()->after('tax_number_2');
            });
        }

        if (! Schema::hasColumn('transactions', 'iec_no')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->string('iec_no', 100)->nullable()->after('custom_field_4');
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
        Schema::table('business', function (Blueprint $table) {
            $table->dropColumn('iec_no');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn('iec_no');
        });
    }
};
