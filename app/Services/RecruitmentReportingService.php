<?php

namespace App\Services;

use App\Models\Candidate;
use App\Models\JobOpening;
use App\Models\RecruitmentStage;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class RecruitmentReportingService
{
    public function __construct(
        private RecruitmentMetricsService $metricsService
    ) {
    }

    /**
     * Build monthly Calling / Offers / Joins report for a calendar year.
     *
     * Calling  = new candidates applied in the month
     * Offers   = candidates who received an offer in the month
     * Joins    = candidates moved to Hired stage in the month
     */
    public function monthlyActivity(int $year): array
    {
        $months = $this->monthLabels($year);

        $calling = array_fill(1, 12, 0);
        $offers = $this->metricsService->monthlyOffersForYear($year);
        $joins = $this->metricsService->monthlyJoinsForYear($year);

        $callingRows = Candidate::query()
            ->whereYear('applied_date', $year)
            ->selectRaw('MONTH(applied_date) as month_num, COUNT(*) as total')
            ->groupBy('month_num')
            ->pluck('total', 'month_num');

        foreach ($callingRows as $month => $total) {
            $calling[(int) $month] = (int) $total;
        }

        $rows = [];
        foreach ($months as $monthNum => $label) {
            $rows[] = [
                'month' => $label,
                'month_num' => $monthNum,
                'calling' => $calling[$monthNum],
                'offers' => $offers[$monthNum],
                'joins' => $joins[$monthNum],
            ];
        }

        return [
            'year' => $year,
            'rows' => $rows,
            'totals' => [
                'calling' => array_sum($calling),
                'offers' => array_sum($offers),
                'joins' => array_sum($joins),
            ],
            'chart' => [
                'labels' => array_column($rows, 'month'),
                'calling' => array_column($rows, 'calling'),
                'offers' => array_column($rows, 'offers'),
                'joins' => array_column($rows, 'joins'),
            ],
        ];
    }

    /**
     * Position (job title) x month candidate count matrix.
     */
    public function openingDateCountMatrix(int $year): array
    {
        $monthHeaders = $this->monthDateHeaders($year);

        $counts = Candidate::query()
            ->join('job_openings', 'job_openings.id', '=', 'candidates.job_opening_id')
            ->whereYear('candidates.applied_date', $year)
            ->selectRaw('job_openings.title as position, MONTH(candidates.applied_date) as month_num, COUNT(*) as total')
            ->groupBy('job_openings.title', 'month_num')
            ->get();

        $matrix = [];
        foreach ($counts as $row) {
            $title = (string) $row->position;
            $month = (int) $row->month_num;
            if (! isset($matrix[$title])) {
                $matrix[$title] = array_fill(1, 12, 0);
            }
            $matrix[$title][$month] = (int) $row->total;
        }

        $allTitles = JobOpening::orderBy('title')->pluck('title')->unique()->values();
        foreach ($allTitles as $title) {
            if (! isset($matrix[$title])) {
                $matrix[$title] = array_fill(1, 12, 0);
            }
        }

        ksort($matrix);

        $rows = [];
        foreach ($matrix as $position => $monthValues) {
            $rows[] = [
                'position' => $position,
                'job_opening_id' => JobOpening::where('title', $position)->value('id'),
                'months' => $monthValues,
                'row_total' => array_sum($monthValues),
            ];
        }

        usort($rows, function ($a, $b) {
            if ($b['row_total'] === $a['row_total']) {
                return strcmp($a['position'], $b['position']);
            }

            return $b['row_total'] <=> $a['row_total'];
        });

        return [
            'year' => $year,
            'month_headers' => $monthHeaders,
            'rows' => $rows,
        ];
    }

    public function availableYears(): Collection
    {
        $candidateYears = Candidate::query()
            ->selectRaw('DISTINCT YEAR(applied_date) as y')
            ->whereNotNull('applied_date')
            ->pluck('y');

        $jobYears = JobOpening::query()
            ->selectRaw('DISTINCT YEAR(created_at) as y')
            ->pluck('y');

        return $candidateYears
            ->merge($jobYears)
            ->push((int) date('Y'))
            ->filter()
            ->map(fn ($y) => (int) $y)
            ->unique()
            ->sortDesc()
            ->values();
    }

    private function monthLabels(int $year): array
    {
        $suffix = substr((string) $year, -2);
        $labels = [];
        for ($m = 1; $m <= 12; $m++) {
            $labels[$m] = Carbon::create($year, $m, 1)->format('F') . '-' . $suffix;
        }

        return $labels;
    }

    private function monthDateHeaders(int $year): array
    {
        $headers = [];
        for ($m = 1; $m <= 12; $m++) {
            $headers[$m] = Carbon::create($year, $m, 1)->format('d-m-Y');
        }

        return $headers;
    }
}
