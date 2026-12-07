<?php

namespace Modules\Essentials\Console;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Modules\Essentials\Entities\EssentialsAttendance;

class AutoClockOutUser extends Command
{
    /**
     * The console command name.
     *
     * @var string
     */
    protected $signature = 'pos:autoClockOutUser';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Auto clock out user for a given time';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $now = Carbon::now();
        $today = $now->toDateString();

        // Shift-based auto clockout: if shift auto_clockout_time has passed today, close open check-ins.
        $shift_attendances = EssentialsAttendance::query()
            ->join('essentials_shifts as es', 'essentials_attendances.essentials_shift_id', '=', 'es.id')
            ->where('es.is_allowed_auto_clockout', 1)
            ->whereNotNull('es.auto_clockout_time')
            ->whereNull('essentials_attendances.clock_out_time')
            ->whereDate('essentials_attendances.clock_in_time', $today)
            ->whereRaw('TIME(es.auto_clockout_time) <= ?', [$now->format('H:i:s')])
            ->select(
                'essentials_attendances.id',
                'essentials_attendances.clock_in_time',
                'es.auto_clockout_time'
            )
            ->get();

        foreach ($shift_attendances as $attendance) {
            $clock_out = Carbon::parse($today.' '.Carbon::parse($attendance->auto_clockout_time)->format('H:i:s'));

            // Never set clock-out before clock-in.
            if ($clock_out->lt(Carbon::parse($attendance->clock_in_time))) {
                $clock_out = $now;
            }

            EssentialsAttendance::where('id', $attendance->id)->update([
                'clock_out_time' => $clock_out->toDateTimeString(),
                'clock_out_note' => 'Auto clock out',
            ]);
        }

        // After 7:30 PM, auto-checkout today's remaining open check-ins.
        if ($now->format('H:i:s') >= '19:30:00') {
            EssentialsAttendance::whereNull('clock_out_time')
                ->whereDate('clock_in_time', $today)
                ->update([
                    'clock_out_time' => $now->toDateTimeString(),
                    'clock_out_note' => 'Auto clock out (7:30 PM)',
                ]);
        }

        // Safety net: close stale open check-ins from previous days at 19:30 of their own clock-in date.
        $stale_rows = EssentialsAttendance::whereNull('clock_out_time')
            ->whereDate('clock_in_time', '<', $today)
            ->get(['id', 'clock_in_time']);

        foreach ($stale_rows as $stale) {
            $in_dt = Carbon::parse($stale->clock_in_time);
            $auto_out = $in_dt->copy()->setTime(19, 30, 0);
            if ($auto_out->lte($in_dt)) {
                $auto_out = $in_dt->copy()->endOfDay();
            }

            EssentialsAttendance::where('id', $stale->id)->update([
                'clock_out_time' => $auto_out->toDateTimeString(),
                'clock_out_note' => 'Auto clock out (stale)',
            ]);
        }
    }
}
