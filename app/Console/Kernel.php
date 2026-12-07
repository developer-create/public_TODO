<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $env = config('app.env');
        $email = config('mail.username');
            $schedule->command('reminders:send-notifications')->everyMinute();
            $schedule->command('pos:autoClockOutUser')->everyThirtyMinutes();
            $schedule->command('hrm:generate-eod-reports')->dailyAt('19:00');
            $schedule->call(function () {
                app(\App\Services\RecruitmentGoogleSheetSyncService::class)->syncAllConnectedWebApps(true);
            })->everyFiveMinutes()->name('recruitment-google-sheet-sync')->withoutOverlapping();


        if ($env === 'live') {
            //Scheduling backup, specify the time when the backup will get cleaned & time when it will run.
            $schedule->command('backup:run')->dailyAt('23:50');

            //Schedule to create recurring invoices
            $schedule->command('pos:generateSubscriptionInvoices')->dailyAt('23:30');
            $schedule->command('pos:updateRewardPoints')->dailyAt('23:45');

            $schedule->command('pos:autoSendPaymentReminder')->dailyAt('8:00');

            // Weekly performance snapshot every Monday 00:10 (previous week gets captured in weekly cycle).
            $schedule->command('performance:weekly')->weeklyOn(1, '00:10');
            // Monthly rollup on 1st day of month at 00:40.
            $schedule->command('performance:monthly')->monthlyOn(1, '00:40');

        }

        if ($env === 'demo') {
            //IMPORTANT NOTE: This command will delete all business details and create dummy business, run only in demo server.
            $schedule->command('pos:dummyBusiness')
                    ->cron('0 */3 * * *')
                    //->everyThirtyMinutes()
                    ->emailOutputTo($email);
        }
    }

    /**
     * Register the Closure based commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');
        require base_path('routes/console.php');
    }
}
