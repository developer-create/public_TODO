<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role_checklists', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('business_id');
            $table->string('name');
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index('business_id');
        });

        Schema::create('role_checklist_points', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('role_checklist_id');
            $table->text('point');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->foreign('role_checklist_id')
                ->references('id')
                ->on('role_checklists')
                ->cascadeOnDelete();
            $table->index(['role_checklist_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_checklist_points');
        Schema::dropIfExists('role_checklists');
    }
};
