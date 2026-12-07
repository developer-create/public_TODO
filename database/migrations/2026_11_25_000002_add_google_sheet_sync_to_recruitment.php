<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class AddGoogleSheetSyncToRecruitment extends Migration
{
    public function up()
    {
        Schema::table('candidates', function (Blueprint $table) {
            if (! Schema::hasColumn('candidates', 'sheet_name')) {
                $table->string('sheet_name', 150)->nullable()->after('job_opening_id')->index();
            }
            if (! Schema::hasColumn('candidates', 'sheet_row_number')) {
                $table->unsignedInteger('sheet_row_number')->nullable()->after('sheet_name')->index();
            }
            if (! Schema::hasColumn('candidates', 'sheet_department')) {
                $table->string('sheet_department', 150)->nullable()->after('sheet_row_number')->index();
            }
            if (! Schema::hasColumn('candidates', 'sheet_sync_key')) {
                $table->string('sheet_sync_key', 191)->nullable()->after('sheet_department')->index();
            }
            if (! Schema::hasColumn('candidates', 'sheet_extra_data')) {
                $table->json('sheet_extra_data')->nullable()->after('sheet_sync_key');
            }
            if (! Schema::hasColumn('candidates', 'last_synced_at')) {
                $table->timestamp('last_synced_at')->nullable()->after('sheet_extra_data');
            }
        });

        if (! Schema::hasTable('recruitment_sheet_configs')) {
            Schema::create('recruitment_sheet_configs', function (Blueprint $table) {
                $table->id();
                $table->string('spreadsheet_id', 191)->default('1EfbHaj1FW6qCxXTWPN8yAfbPphlpQ4ZL0mKJP-V5uSk');
                $table->string('spreadsheet_name', 191)->default('Akalp_Recruitment_Tracker_');
                $table->string('spreadsheet_url', 500)->default('https://docs.google.com/spreadsheets/d/1EfbHaj1FW6qCxXTWPN8yAfbPphlpQ4ZL0mKJP-V5uSk/edit?usp=drivesdk');
                $table->string('webapp_url', 500)->nullable();
                $table->string('sync_secret', 120)->nullable();
                $table->boolean('auto_sync_enabled')->default(true);
                $table->timestamp('last_synced_at')->nullable();
                $table->text('last_sync_summary')->nullable();
                $table->text('last_sync_error')->nullable();
                $table->timestamps();
            });

            DB::table('recruitment_sheet_configs')->insert([
                'spreadsheet_id' => '1EfbHaj1FW6qCxXTWPN8yAfbPphlpQ4ZL0mKJP-V5uSk',
                'spreadsheet_name' => 'Akalp_Recruitment_Tracker_',
                'spreadsheet_url' => 'https://docs.google.com/spreadsheets/d/1EfbHaj1FW6qCxXTWPN8yAfbPphlpQ4ZL0mKJP-V5uSk/edit?usp=drivesdk',
                'sync_secret' => 'akalp_recruit_' . substr(md5('1EfbHaj1FW6qCxXTWPN8yAfbPphlpQ4ZL0mKJP-V5uSk'), 0, 16),
                'auto_sync_enabled' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down()
    {
        Schema::dropIfExists('recruitment_sheet_configs');

        Schema::table('candidates', function (Blueprint $table) {
            foreach (['sheet_name', 'sheet_row_number', 'sheet_department', 'sheet_sync_key', 'sheet_extra_data', 'last_synced_at'] as $col) {
                if (Schema::hasColumn('candidates', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
}
