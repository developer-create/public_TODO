<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::create('recruitment_stages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->integer('order')->default(0);
            $table->string('color_code')->nullable();
            $table->timestamps();
        });

        // Insert default stages
        $stages = [
            ['name' => 'Applied', 'order' => 1, 'color_code' => '#6c757d', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Screening', 'order' => 2, 'color_code' => '#17a2b8', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Submissions', 'order' => 3, 'color_code' => '#007bff', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Interview', 'order' => 4, 'color_code' => '#ffc107', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Offered', 'order' => 5, 'color_code' => '#28a745', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Hired', 'order' => 6, 'color_code' => '#20c997', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Rejected', 'order' => 7, 'color_code' => '#dc3545', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Archived', 'order' => 8, 'color_code' => '#343a40', 'created_at' => now(), 'updated_at' => now()]
        ];
        
        DB::table('recruitment_stages')->insert($stages);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('recruitment_stages');
    }
};
