<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('interviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained('candidates')->onDelete('cascade');
            $table->foreignId('job_opening_id')->constrained('job_openings')->onDelete('cascade');
            $table->date('interview_date');
            $table->time('interview_time');
            $table->string('interview_type')->default('Online'); // Phone, Online, Offline
            $table->string('interview_round')->default('HR'); // HR, Technical, Final
            $table->string('interviewer_name')->nullable();
            $table->string('interviewer_email')->nullable();
            $table->string('meeting_link')->nullable();
            $table->string('location')->nullable();
            $table->text('notes')->nullable();
            $table->string('status')->default('Scheduled'); // Scheduled, Completed, Cancelled, Rescheduled
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interviews');
    }
};
