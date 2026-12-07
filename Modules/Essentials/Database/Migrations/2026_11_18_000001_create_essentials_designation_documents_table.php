<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEssentialsDesignationDocumentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (! Schema::hasTable('essentials_designation_documents')) {
            Schema::create('essentials_designation_documents', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('business_id')->unsigned()->index();
                $table->integer('designation_id')->unsigned()->index();
                $table->string('kpi_file')->nullable();
                $table->string('kra_file')->nullable();
                $table->string('sop_file')->nullable();
                $table->timestamps();

                $table->unique(['business_id', 'designation_id'], 'edd_business_designation_unique');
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
        Schema::dropIfExists('essentials_designation_documents');
    }
}
