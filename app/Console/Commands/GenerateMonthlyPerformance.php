<?php

namespace App\Console\Commands;

use App\Business;
use Illuminate\Console\Command;
use Modules\Essentials\Utils\PerformanceAutomationUtil;

class GenerateMonthlyPerformance extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'performance:monthly
                            {--business_id= : Generate for a single business}
                            {--month= : Month number (1-12)}
                            {--year= : Year (YYYY)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate monthly employee performance rollup from weekly snapshots';

    public function handle(PerformanceAutomationUtil $automation)
    {
        $business_id = $this->option('business_id');
        $month = $this->option('month') ? (int) $this->option('month') : null;
        $year = $this->option('year') ? (int) $this->option('year') : null;

        $business_ids = [];
        if (! empty($business_id)) {
            $business_ids = [(int) $business_id];
        } else {
            $business_ids = Business::pluck('id')->toArray();
        }

        $total = 0;
        foreach ($business_ids as $bid) {
            $count = $automation->generateMonthly((int) $bid, $month, $year);
            $this->info("Business {$bid}: generated {$count} monthly rows.");
            $total += $count;
        }

        $this->info("Done. Total monthly rows generated/updated: {$total}");

        return self::SUCCESS;
    }
}

