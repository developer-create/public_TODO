<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('research_paper_reviews')) {
            return;
        }

        Schema::create('research_paper_reviews', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('business_id')->index();
            $table->unsignedInteger('created_by')->nullable()->index();

            $table->string('paper_title');
            $table->string('authors')->nullable();
            $table->string('journal_or_conference')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('reviewer_name')->nullable();
            $table->date('review_date')->nullable();

            $table->text('abstract_summary')->nullable();
            $table->text('introduction_review')->nullable();
            $table->text('literature_review_analysis')->nullable();
            $table->text('methodology_review')->nullable();
            $table->text('results_findings')->nullable();
            $table->text('discussion_analysis')->nullable();
            $table->text('strengths')->nullable();
            $table->text('weaknesses_limitations')->nullable();
            $table->text('conclusion_review')->nullable();
            $table->text('final_evaluation')->nullable();
            $table->text('key_takeaways')->nullable();

            $table->timestamps();
        });

        if (class_exists(\App\System::class)) {
            \App\System::addProperty('researchpaperreview_version', '1.0.0');
        }
    }

    public function down()
    {
        Schema::dropIfExists('research_paper_reviews');
    }
};
