<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('certificate_of_analyses')) {
            return;
        }

        Schema::create('certificate_of_analyses', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('business_id')->index();
            $table->unsignedInteger('created_by')->nullable()->index();

            $table->string('company_name')->default('JITAL SOLUTION');
            $table->string('document_title')->default('Certificate of Analysis (Client Copy)');

            $table->string('product_name');
            $table->string('batch_no')->nullable();
            $table->string('report_no')->nullable();
            $table->date('report_date')->nullable();

            $table->json('key_results')->nullable();

            $table->text('verification_url')->nullable();
            $table->string('footer_authorized_line')->default('Authorized by JITAL SOLUTION Pvt Ltd');

            $table->timestamps();
        });

        if (class_exists(\App\System::class)) {
            \App\System::addProperty('certificateofanalysis_version', '1.0.0');
        }
    }

    public function down()
    {
        Schema::dropIfExists('certificate_of_analyses');
    }
};
