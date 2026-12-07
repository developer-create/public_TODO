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
    public function up(): void
    {
        Schema::create('job_openings', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->foreignId('department_id')->nullable()->constrained('departments')->onDelete('set null');
            $table->integer('no_of_positions')->default(1);
            $table->string('job_type')->default('Full Time'); // Full Time / Part Time / Internship / Contract
            $table->string('experience_required')->nullable();
            $table->string('salary_range')->nullable();
            $table->string('location')->nullable();
            $table->text('skills_required')->nullable();
            $table->longText('description')->nullable();
            $table->longText('responsibilities')->nullable();
            $table->longText('qualification')->nullable();
            $table->string('status')->default('Open'); // Open / Closed / On Hold
            $table->unsignedInteger('created_by')->nullable();
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('job_openings');
    }
};
