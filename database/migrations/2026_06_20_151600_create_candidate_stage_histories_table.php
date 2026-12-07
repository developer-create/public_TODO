<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidate_stage_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained('candidates')->onDelete('cascade');
            $table->foreignId('from_stage_id')->nullable()->constrained('recruitment_stages')->onDelete('set null');
            $table->foreignId('to_stage_id')->constrained('recruitment_stages')->onDelete('cascade');
            $table->unsignedInteger('moved_by')->nullable();
            $table->foreign('moved_by')->references('id')->on('users')->onDelete('set null');
            $table->text('notes')->nullable();
            $table->integer('duration_minutes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidate_stage_histories');
    }
};
