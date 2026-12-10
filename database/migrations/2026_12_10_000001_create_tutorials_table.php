<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;

class CreateTutorialsTable extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('tutorials')) {
            Schema::create('tutorials', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('business_id')->index();
                $table->string('title');
                $table->text('description')->nullable();
                $table->string('video_path')->nullable();
                $table->string('video_url')->nullable();
                $table->unsignedInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        $perms = ['tutorial.view', 'tutorial.create', 'tutorial.update', 'tutorial.delete'];
        foreach ($perms as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }
    }

    public function down()
    {
        Schema::dropIfExists('tutorials');
    }
}
