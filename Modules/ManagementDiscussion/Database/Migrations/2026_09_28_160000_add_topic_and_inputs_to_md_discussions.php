<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('md_discussions')) {
            return;
        }

        $addTopic = ! Schema::hasColumn('md_discussions', 'topic');
        $addTeam = ! Schema::hasColumn('md_discussions', 'team_inputs');
        $addMgmt = ! Schema::hasColumn('md_discussions', 'management_inputs');
        if (! $addTopic && ! $addTeam && ! $addMgmt) {
            return;
        }

        Schema::table('md_discussions', function (Blueprint $table) use ($addTopic, $addTeam, $addMgmt) {
            if ($addTopic) {
                $table->string('topic')->nullable();
            }
            if ($addTeam) {
                $table->text('team_inputs')->nullable();
            }
            if ($addMgmt) {
                $table->text('management_inputs')->nullable();
            }
        });
    }

    public function down()
    {
        if (! Schema::hasTable('md_discussions')) {
            return;
        }

        $drops = [];
        foreach (['topic', 'team_inputs', 'management_inputs'] as $col) {
            if (Schema::hasColumn('md_discussions', $col)) {
                $drops[] = $col;
            }
        }
        if (empty($drops)) {
            return;
        }

        Schema::table('md_discussions', function (Blueprint $table) use ($drops) {
            $table->dropColumn($drops);
        });
    }
};
