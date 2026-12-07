<?php

namespace App\Console\Commands;

use App\Business;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Modules\Essentials\Utils\PerformanceAutomationUtil;

class GenerateWeeklyPerformance extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'performance:weekly
                            {--business_id= : Generate for a single business}
                            {--week_start= : Week start date (YYYY-MM-DD)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate weekly employee performance snapshots from project task completion';

    public function handle(PerformanceAutomationUtil $automation)
    {
        $business_id = $this->option('business_id');
        $week_start_opt = $this->option('week_start');
        $week_start = $week_start_opt ? Carbon::parse($week_start_opt)->startOfWeek(Carbon::MONDAY) : now()->startOfWeek(Carbon::MONDAY);

        $business_ids = [];
        if (! empty($business_id)) {
            $business_ids = [(int) $business_id];
        } else {
            $business_ids = Business::pluck('id')->toArray();
        }

        $total = 0;
        foreach ($business_ids as $bid) {
            $count = $automation->generateWeekly((int) $bid, $week_start);
            $this->info("Business {$bid}: generated {$count} weekly rows.");
            $total += $count;
        }

        $this->info("Done. Total weekly rows generated/updated: {$total}");

        return self::SUCCESS;
    }
}

