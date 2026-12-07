<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('md_discussions')) {
            Schema::create('md_discussions', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('business_id')->index();
                $table->string('ref_no', 40)->index();
                $table->date('discussion_date');
                $table->unsignedInteger('project_checklist_id')->index();
                $table->unsignedInteger('project_task_id')->nullable()->index();
                $table->string('subject');
                $table->text('minutes')->nullable();
                $table->string('status', 32)->default('under_discussion')->index();
                $table->unsignedInteger('created_by')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('md_discussion_notes')) {
            Schema::create('md_discussion_notes', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('md_discussion_id')->index();
                $table->unsignedInteger('user_id')->nullable()->index();
                $table->text('note');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('md_discussion_user')) {
            Schema::create('md_discussion_user', function (Blueprint $table) {
                $table->unsignedInteger('md_discussion_id');
                $table->unsignedInteger('user_id');
                $table->primary(['md_discussion_id', 'user_id']);
            });
        }

        if (! Schema::hasTable('md_decisions')) {
            Schema::create('md_decisions', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('business_id')->index();
                $table->string('ref_no', 40)->index();
                $table->date('decision_date');
                $table->unsignedInteger('project_checklist_id')->index();
                $table->unsignedInteger('project_task_id')->nullable()->index();
                $table->unsignedInteger('md_discussion_id')->nullable()->index();
                $table->string('subject');
                $table->text('recommendation')->nullable();
                $table->decimal('budget', 22, 4)->nullable();
                $table->unsignedInteger('approved_by')->nullable()->index();
                $table->date('due_date')->nullable();
                $table->string('status', 32)->default('pending')->index();
                $table->text('approval_note')->nullable();
                $table->unsignedInteger('created_by')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('md_decisions');
        Schema::dropIfExists('md_discussion_user');
        Schema::dropIfExists('md_discussion_notes');
        Schema::dropIfExists('md_discussions');
    }
};
