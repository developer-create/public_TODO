<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class AddMultiWorkbookSyncToRecruitment extends Migration
{
    public function up()
    {
        Schema::table('candidates', function (Blueprint $table) {
            if (! Schema::hasColumn('candidates', 'sheet_config_id')) {
                $table->unsignedBigInteger('sheet_config_id')->nullable()->after('job_opening_id')->index();
            }
        });

        $akalpId = DB::table('recruitment_sheet_configs')
            ->where('spreadsheet_id', '1EfbHaj1FW6qCxXTWPN8yAfbPphlpQ4ZL0mKJP-V5uSk')
            ->value('id');

        if ($akalpId) {
            DB::table('candidates')
                ->whereNotNull('sheet_name')
                ->whereNull('sheet_config_id')
                ->update(['sheet_config_id' => $akalpId]);
        }

        $trackers = [
            [
                'spreadsheet_id' => '1l0BtvJ8-DVBH-2MOO7gQwcbxxChefewC',
                'spreadsheet_name' => 'JITAL_SOLUTION_Recruitment_Tracker_',
                'spreadsheet_url' => 'https://docs.google.com/spreadsheets/d/1l0BtvJ8-DVBH-2MOO7gQwcbxxChefewC/edit?usp=drivesdk&ouid=107984789279110723395&rtpof=true&sd=true',
                'sync_secret' => 'jital_recruit_' . substr(md5('1l0BtvJ8-DVBH-2MOO7gQwcbxxChefewC'), 0, 16),
            ],
            [
                'spreadsheet_id' => '1tMduTxo783qcNCYdaBDG7lKYJFGhQ7qZiUIn-HYyELk',
                'spreadsheet_name' => 'Coaching Project Hiring Tracker',
                'spreadsheet_url' => 'https://docs.google.com/spreadsheets/d/1tMduTxo783qcNCYdaBDG7lKYJFGhQ7qZiUIn-HYyELk/edit?usp=drivesdk',
                'sync_secret' => 'coaching_recruit_' . substr(md5('1tMduTxo783qcNCYdaBDG7lKYJFGhQ7qZiUIn-HYyELk'), 0, 16),
            ],
        ];

        foreach ($trackers as $t) {
            $exists = DB::table('recruitment_sheet_configs')
                ->where('spreadsheet_id', $t['spreadsheet_id'])
                ->exists();
            if (! $exists) {
                DB::table('recruitment_sheet_configs')->insert([
                    'spreadsheet_id' => $t['spreadsheet_id'],
                    'spreadsheet_name' => $t['spreadsheet_name'],
                    'spreadsheet_url' => $t['spreadsheet_url'],
                    'sync_secret' => $t['sync_secret'],
                    'auto_sync_enabled' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down()
    {
        Schema::table('candidates', function (Blueprint $table) {
            if (Schema::hasColumn('candidates', 'sheet_config_id')) {
                $table->dropColumn('sheet_config_id');
            }
        });
    }
}
