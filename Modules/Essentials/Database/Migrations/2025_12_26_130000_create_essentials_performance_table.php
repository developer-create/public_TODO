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
        if (Schema::hasTable('essentials_performance')) {
            return;
        }

        Schema::create('essentials_performance', function (Blueprint $table) {
            $table->id();
            $table->integer('business_id')->unsigned();
            $table->integer('user_id')->unsigned();
            $table->string('month'); // YYYY-MM format
            $table->year('year');
            
            // Performance Scores (0-100)
            $table->decimal('attendance_score', 5, 2)->default(0);
            $table->decimal('task_completion_score', 5, 2)->default(0);
            $table->decimal('behavior_score', 5, 2)->default(0);
            $table->decimal('office_discipline_score', 5, 2)->default(0);
            $table->decimal('overall_score', 5, 2)->default(0);
            
            // Manual ratings by HR
            $table->text('behavior_comments')->nullable();
            $table->text('discipline_comments')->nullable();
            $table->text('overall_comments')->nullable();
            
            // Performance grade
            $table->enum('grade', ['A+', 'A', 'B+', 'B', 'C+', 'C', 'D', 'F'])->nullable();
            
            // Tracking
            $table->integer('rated_by')->unsigned()->nullable(); // HR who rated
            $table->boolean('is_finalized')->default(false);
            $table->timestamp('finalized_at')->nullable();
            
            $table->timestamps();
            
            $table->foreign('business_id')->references('id')->on('business')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('rated_by')->references('id')->on('users')->onDelete('set null');
            
            $table->unique(['business_id', 'user_id', 'month', 'year']);
            $table->index(['business_id', 'month', 'year']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('essentials_performance');
    }
};