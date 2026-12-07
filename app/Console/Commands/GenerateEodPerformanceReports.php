<?php

namespace App\Console\Commands;

use App\Business;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Modules\Essentials\Utils\EodPerformanceUtil;

class GenerateEodPerformanceReports extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'hrm:generate-eod-reports {--date= : Date (YYYY-MM-DD), defaults to today} {--business_id= : Specific business ID}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically generate EOD performance reports from daily KPI logs, tasks, and attendance.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(EodPerformanceUtil $eodUtil)
    {
        $date = $this->option('date') ? Carbon::parse($this->option('date')) : now();
        $business_id = $this->option('business_id');

        $business_ids = $business_id
            ? [(int) $business_id]
            : Business::pluck('id')->toArray();

        $total = 0;
        foreach ($business_ids as $bid) {
            $count = $eodUtil->generateEodForDate((int) $bid, $date);
            $total += $count;
            $this->info("Business {$bid}: generated {$count} EOD reports for {$date->toDateString()}.");
        }

        return Command::SUCCESS;
    }
}
