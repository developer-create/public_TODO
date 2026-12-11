<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDocumentToMdDiscussionsAndNotes extends Migration
{
    public function up()
    {
        if (Schema::hasTable('md_discussions')) {
            Schema::table('md_discussions', function (Blueprint $table) {
                if (! Schema::hasColumn('md_discussions', 'document_path')) {
                    $table->string('document_path')->nullable()->after('inputs');
                }
                if (! Schema::hasColumn('md_discussions', 'document_name')) {
                    $table->string('document_name')->nullable()->after('document_path');
                }
            });
        }

        if (Schema::hasTable('md_discussion_notes')) {
            Schema::table('md_discussion_notes', function (Blueprint $table) {
                if (! Schema::hasColumn('md_discussion_notes', 'document_path')) {
                    $table->string('document_path')->nullable()->after('note');
                }
                if (! Schema::hasColumn('md_discussion_notes', 'document_name')) {
                    $table->string('document_name')->nullable()->after('document_path');
                }
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('md_discussions')) {
            Schema::table('md_discussions', function (Blueprint $table) {
                if (Schema::hasColumn('md_discussions', 'document_name')) {
                    $table->dropColumn('document_name');
                }
                if (Schema::hasColumn('md_discussions', 'document_path')) {
                    $table->dropColumn('document_path');
                }
            });
        }

        if (Schema::hasTable('md_discussion_notes')) {
            Schema::table('md_discussion_notes', function (Blueprint $table) {
                if (Schema::hasColumn('md_discussion_notes', 'document_name')) {
                    $table->dropColumn('document_name');
                }
                if (Schema::hasColumn('md_discussion_notes', 'document_path')) {
                    $table->dropColumn('document_path');
                }
            });
        }
    }
}
