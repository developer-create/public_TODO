<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('checklist_tracker_entries')) {
            Schema::create('checklist_tracker_entries', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('business_id')->index();
                $table->string('tracker_key', 60)->index();
                $table->string('period_key', 20)->index(); // YYYY-MM
                $table->date('entry_date')->nullable()->index();
                $table->string('title', 255);
                $table->string('category', 120)->nullable();
                $table->string('sub_text', 255)->nullable();
                $table->string('status', 60)->nullable();
                $table->decimal('qty_opening', 15, 2)->nullable();
                $table->decimal('qty_added', 15, 2)->nullable();
                $table->decimal('qty_used', 15, 2)->nullable();
                $table->decimal('qty_closing', 15, 2)->nullable();
                $table->decimal('amount', 15, 2)->nullable();
                $table->string('reference_no', 120)->nullable();
                $table->string('proof_url', 500)->nullable();
                $table->text('remarks')->nullable();
                $table->longText('meta')->nullable();
                $table->unsignedInteger('created_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('checklist_tracker_entries');
    }
};
