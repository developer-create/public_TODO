<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('candidates', function (Blueprint $table) {
            $table->decimal('total_score', 5, 2)->nullable()->after('status');
            $table->string('recommendation')->nullable()->after('total_score');
            $table->timestamp('last_evaluated_at')->nullable()->after('recommendation');
        });

        Schema::create('candidate_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained('candidates')->onDelete('cascade');
            $table->foreignId('interview_id')->nullable()->constrained('interviews')->onDelete('set null');
            $table->unsignedInteger('evaluator_id')->nullable();
            $table->foreign('evaluator_id')->references('id')->on('users')->onDelete('set null');
            $table->unsignedTinyInteger('education_score')->default(0);
            $table->unsignedTinyInteger('experience_score')->default(0);
            $table->unsignedTinyInteger('technical_skills_score')->default(0);
            $table->unsignedTinyInteger('communication_score')->default(0);
            $table->unsignedTinyInteger('interview_performance_score')->default(0);
            $table->unsignedTinyInteger('practical_test_score')->default(0);
            $table->unsignedTinyInteger('problem_solving_score')->default(0);
            $table->unsignedTinyInteger('cultural_fit_score')->default(0);
            $table->unsignedTinyInteger('stability_score')->default(0);
            $table->unsignedTinyInteger('salary_availability_score')->default(0);
            $table->decimal('total_score', 5, 2)->default(0);
            $table->string('recommendation')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('candidate_mandatory_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained('candidates')->onDelete('cascade');
            $table->string('identity_verification')->default('pending');
            $table->string('employment_verification')->default('pending');
            $table->string('education_verification')->default('pending');
            $table->string('reference_check')->default('pending');
            $table->string('background_check')->default('pending');
            $table->string('notice_salary_confirmation')->default('pending');
            $table->string('conflict_of_interest')->default('pending');
            $table->string('eligibility_to_work')->default('pending');
            $table->text('notes')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');
            $table->timestamps();

            $table->unique('candidate_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidate_mandatory_checks');
        Schema::dropIfExists('candidate_evaluations');

        Schema::table('candidates', function (Blueprint $table) {
            $table->dropColumn(['total_score', 'recommendation', 'last_evaluated_at']);
        });
    }
};
