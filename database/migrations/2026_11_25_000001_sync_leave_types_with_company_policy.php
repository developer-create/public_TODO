<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class SyncLeaveTypesWithCompanyPolicy extends Migration
{
    /**
     * Run the migrations.
     *
     * Aligns essentials_leave_types with Akalp Techno Media Solutions LLP's Leave Policy:
     * - Casual Leave: 6 days/year, 1 day every 2 months, paid, calendar year (no carry forward)
     * - Paid Leave: 6 days/year, annual credit (Diwali Vacation), paid
     * - Sick Leave: kept for historical records, marked unpaid (is_paid = 0, medical cert rule)
     * - Leave Without Pay (LWP): unpaid, no fixed cap
     * - Compensatory Off (Comp-Off): paid against approved Sunday/Holiday work, non-encashable
     *
     * @return void
     */
    public function up()
    {
        $now = now();
        $businessIds = DB::table('essentials_leave_types')
            ->distinct()
            ->pluck('business_id')
            ->toArray();

        if (empty($businessIds)) {
            $businessIds = [1];
        }

        foreach ($businessIds as $businessId) {
            // 1. Casual Leave: 6/year, 1 day every 2 months, paid
            $casual = DB::table('essentials_leave_types')
                ->where('business_id', $businessId)
                ->whereRaw('LOWER(leave_type) LIKE ?', ['%casual%'])
                ->first();

            if ($casual) {
                DB::table('essentials_leave_types')
                    ->where('id', $casual->id)
                    ->update([
                        'max_leave_count' => 6,
                        'leave_count_interval' => 'year',
                        'frequency_limit_enabled' => 1,
                        'frequency_limit_count' => 1,
                        'frequency_limit_interval' => '2_months',
                        'max_leaves_per_month' => 1,
                        'is_paid' => 1,
                        'updated_at' => $now,
                    ]);
            } else {
                DB::table('essentials_leave_types')->insert([
                    'leave_type' => 'Casual Leave',
                    'max_leave_count' => 6,
                    'leave_count_interval' => 'year',
                    'business_id' => $businessId,
                    'frequency_limit_enabled' => 1,
                    'frequency_limit_count' => 1,
                    'frequency_limit_interval' => '2_months',
                    'max_leaves_per_month' => 1,
                    'is_paid' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            // 2. Paid Leave: 6/year, annual credit (Diwali Vacation), paid
            $paid = DB::table('essentials_leave_types')
                ->where('business_id', $businessId)
                ->whereRaw('LOWER(leave_type) LIKE ?', ['%paid leave%'])
                ->first();

            if ($paid) {
                DB::table('essentials_leave_types')
                    ->where('id', $paid->id)
                    ->update([
                        'max_leave_count' => 6,
                        'leave_count_interval' => 'year',
                        'frequency_limit_enabled' => 0,
                        'frequency_limit_count' => null,
                        'frequency_limit_interval' => null,
                        'max_leaves_per_month' => 6,
                        'is_paid' => 1,
                        'updated_at' => $now,
                    ]);
            } else {
                DB::table('essentials_leave_types')->insert([
                    'leave_type' => 'Paid Leave',
                    'max_leave_count' => 6,
                    'leave_count_interval' => 'year',
                    'business_id' => $businessId,
                    'frequency_limit_enabled' => 0,
                    'frequency_limit_count' => null,
                    'frequency_limit_interval' => null,
                    'max_leaves_per_month' => 6,
                    'is_paid' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            // 3. Sick Leave: keep row for existing records, mark unpaid (policy total paid = 12 days: 6 PL + 6 CL)
            $sick = DB::table('essentials_leave_types')
                ->where('business_id', $businessId)
                ->whereRaw('LOWER(leave_type) LIKE ?', ['%sick%'])
                ->first();

            if ($sick) {
                DB::table('essentials_leave_types')
                    ->where('id', $sick->id)
                    ->update([
                        'max_leave_count' => 0,
                        'leave_count_interval' => 'year',
                        'frequency_limit_enabled' => 0,
                        'frequency_limit_count' => null,
                        'frequency_limit_interval' => null,
                        'max_leaves_per_month' => null,
                        'is_paid' => 0,
                        'updated_at' => $now,
                    ]);
            }

            // 4. Leave Without Pay (LWP): unpaid, applicable during probation or after PL/CL exhaustion
            $lwp = DB::table('essentials_leave_types')
                ->where('business_id', $businessId)
                ->where(function ($q) {
                    $q->whereRaw('LOWER(leave_type) LIKE ?', ['%without pay%'])
                      ->orWhereRaw('LOWER(leave_type) LIKE ?', ['%lwp%']);
                })
                ->first();

            if (! $lwp) {
                DB::table('essentials_leave_types')->insert([
                    'leave_type' => 'Leave Without Pay (LWP)',
                    'max_leave_count' => 0,
                    'leave_count_interval' => 'year',
                    'business_id' => $businessId,
                    'frequency_limit_enabled' => 0,
                    'frequency_limit_count' => null,
                    'frequency_limit_interval' => null,
                    'max_leaves_per_month' => null,
                    'is_paid' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            // 5. Compensatory Off (Comp-Off): paid, granted for working on Sundays/declared holidays
            $compOff = DB::table('essentials_leave_types')
                ->where('business_id', $businessId)
                ->where(function ($q) {
                    $q->whereRaw('LOWER(leave_type) LIKE ?', ['%comp-off%'])
                      ->orWhereRaw('LOWER(leave_type) LIKE ?', ['%compensatory%']);
                })
                ->first();

            if (! $compOff) {
                DB::table('essentials_leave_types')->insert([
                    'leave_type' => 'Compensatory Off (Comp-Off)',
                    'max_leave_count' => 0,
                    'leave_count_interval' => 'year',
                    'business_id' => $businessId,
                    'frequency_limit_enabled' => 0,
                    'frequency_limit_count' => null,
                    'frequency_limit_interval' => null,
                    'max_leaves_per_month' => null,
                    'is_paid' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Keep data intact on rollback to avoid breaking leave foreign references.
    }
}
