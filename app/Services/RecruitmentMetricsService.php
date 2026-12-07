<?php

namespace App\Services;

use App\Category;
use App\Models\Candidate;
use App\Models\CandidateStageHistory;
use App\Models\RecruitmentStage;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class RecruitmentMetricsService
{
    public function stageIds(): array
    {
        $stages = RecruitmentStage::pluck('id', 'name');

        return [
            'applied' => $stages['Applied'] ?? null,
            'screening' => $stages['Screening'] ?? null,
            'submissions' => $stages['Submissions'] ?? null,
            'interview' => $stages['Interview'] ?? null,
            'offered' => $stages['Offered'] ?? null,
            'hired' => $stages['Hired'] ?? null,
            'rejected' => $stages['Rejected'] ?? null,
            'archived' => $stages['Archived'] ?? null,
        ];
    }

    /**
     * Offer funnel totals (lifetime).
     */
    public function offerFunnelStats(): array
    {
        $ids = $this->stageIds();

        $offersGiven = $this->countCandidatesWithOffer($ids);
        $joined = $this->countJoined($ids);
        $offerPending = $ids['offered']
            ? Candidate::where('current_stage_id', $ids['offered'])
                ->whereNull('joining_date')
                ->count()
            : 0;
        $offerDeclined = $this->countOfferDeclined($ids);
        $totalRejected = $ids['rejected']
            ? Candidate::where('current_stage_id', $ids['rejected'])->count()
            : 0;

        $offerAcceptanceRate = $offersGiven > 0
            ? round(($joined / $offersGiven) * 100, 1)
            : 0;

        return [
            'offers_given' => $offersGiven,
            'joined' => $joined,
            'offer_pending' => $offerPending,
            'offer_declined' => $offerDeclined,
            'total_rejected' => $totalRejected,
            'offer_acceptance_rate' => $offerAcceptanceRate,
        ];
    }

    public function countCandidatesWithOffer(array $ids): int
    {
        $offerStages = array_values(array_filter([$ids['offered'] ?? null, $ids['hired'] ?? null]));

        return Candidate::query()
            ->where(function ($query) use ($offerStages) {
                $query->whereNotNull('offer_date')
                    ->orWhereNotNull('joining_date');

                if ($offerStages !== []) {
                    $query->orWhereIn('current_stage_id', $offerStages)
                        ->orWhereHas('stageHistories', function ($history) use ($offerStages) {
                            $history->whereIn('to_stage_id', $offerStages);
                        });
                }
            })
            ->count();
    }

    public function countJoined(array $ids): int
    {
        if ($ids['hired']) {
            return Candidate::where('current_stage_id', $ids['hired'])->count();
        }

        return Candidate::whereNotNull('joining_date')->count();
    }

    public function countOfferDeclined(array $ids): int
    {
        if (! $ids['rejected']) {
            return 0;
        }

        $fromDates = Candidate::where('current_stage_id', $ids['rejected'])
            ->whereNotNull('offer_date')
            ->whereNull('joining_date')
            ->count();

        if ($fromDates > 0) {
            return $fromDates;
        }

        $offersGiven = $this->countCandidatesWithOffer($ids);
        $joined = $this->countJoined($ids);
        $offerPending = $ids['offered']
            ? Candidate::where('current_stage_id', $ids['offered'])->count()
            : 0;

        return max(0, $offersGiven - $joined - $offerPending);
    }

    public function monthlyOffersForYear(int $year): array
    {
        $offers = array_fill(1, 12, 0);
        $ids = $this->stageIds();

        $fromOfferDate = Candidate::query()
            ->whereNotNull('offer_date')
            ->whereYear('offer_date', $year)
            ->selectRaw('MONTH(offer_date) as month_num, COUNT(*) as total')
            ->groupBy('month_num')
            ->pluck('total', 'month_num');

        foreach ($fromOfferDate as $month => $total) {
            $offers[(int) $month] += (int) $total;
        }

        $fromJoinWithoutOffer = Candidate::query()
            ->whereNotNull('joining_date')
            ->whereNull('offer_date')
            ->whereYear('joining_date', $year)
            ->selectRaw('MONTH(joining_date) as month_num, COUNT(*) as total')
            ->groupBy('month_num')
            ->pluck('total', 'month_num');

        foreach ($fromJoinWithoutOffer as $month => $total) {
            $offers[(int) $month] += (int) $total;
        }

        $datedCandidateIds = Candidate::query()
            ->where(function ($query) {
                $query->whereNotNull('offer_date')
                    ->orWhereNotNull('joining_date');
            })
            ->pluck('id');

        $historyOffers = $this->monthlyOffersFromStageHistory($year, $ids, $datedCandidateIds);
        foreach ($historyOffers as $month => $total) {
            $offers[$month] += $total;
        }

        return $offers;
    }

    /**
     * Candidate IDs matching a summary report cell (for drill-down links).
     */
    public function candidateIdsForSummaryMetric(
        string $metric,
        int $year,
        ?int $month = null,
        ?int $jobOpeningId = null
    ): Collection {
        $metric = strtolower($metric);

        return match ($metric) {
            'calling' => $this->callingCandidateIds($year, $month, $jobOpeningId),
            'offers' => $this->offerCandidateIds($year, $month, $jobOpeningId),
            'joins' => $this->joinCandidateIds($year, $month, $jobOpeningId),
            default => collect(),
        };
    }

    public function summaryFilterLabel(
        string $metric,
        int $year,
        ?int $month = null,
        ?int $jobOpeningId = null,
        ?string $jobTitle = null
    ): string {
        $metricLabel = ucfirst(strtolower($metric));
        $period = $month
            ? Carbon::create($year, $month, 1)->format('F Y')
            : (string) $year;

        $label = "{$metricLabel} — {$period}";

        if ($jobTitle) {
            $label .= " ({$jobTitle})";
        } elseif ($jobOpeningId) {
            $title = \App\Models\JobOpening::whereKey($jobOpeningId)->value('title');
            if ($title) {
                $label .= " ({$title})";
            }
        }

        return $label;
    }

    private function callingCandidateIds(int $year, ?int $month, ?int $jobOpeningId): Collection
    {
        $query = Candidate::query()
            ->whereYear('applied_date', $year)
            ->when($month, fn ($q) => $q->whereMonth('applied_date', $month))
            ->when($jobOpeningId, fn ($q) => $q->where('job_opening_id', $jobOpeningId));

        return $query->pluck('id');
    }

    private function offerCandidateIds(int $year, ?int $month, ?int $jobOpeningId): Collection
    {
        $ids = collect();
        $ids = $ids->merge($this->offerIdsFromDates($year, $month, $jobOpeningId));

        $datedIds = Candidate::query()
            ->when($jobOpeningId, fn ($q) => $q->where('job_opening_id', $jobOpeningId))
            ->where(function ($query) {
                $query->whereNotNull('offer_date')
                    ->orWhereNotNull('joining_date');
            })
            ->pluck('id');

        $ids = $ids->merge($this->offerIdsFromStageHistory($year, $month, $datedIds, $jobOpeningId));

        return $ids->unique()->values();
    }

    private function joinCandidateIds(int $year, ?int $month, ?int $jobOpeningId): Collection
    {
        $stageIds = $this->stageIds();

        $candidateIds = Candidate::query()
            ->whereNotNull('joining_date')
            ->whereYear('joining_date', $year)
            ->when($month, fn ($q) => $q->whereMonth('joining_date', $month))
            ->when($jobOpeningId, fn ($q) => $q->where('job_opening_id', $jobOpeningId))
            ->when($stageIds['hired'], fn ($q) => $q->where('current_stage_id', $stageIds['hired']))
            ->pluck('id');

        if (! $stageIds['hired']) {
            return $candidateIds->unique()->values();
        }

        $datedJoinIds = Candidate::whereNotNull('joining_date')->pluck('id');

        $historyIds = CandidateStageHistory::query()
            ->where('to_stage_id', $stageIds['hired'])
            ->whereYear('created_at', $year)
            ->when($month, fn ($q) => $q->whereMonth('created_at', $month))
            ->when($datedJoinIds->isNotEmpty(), fn ($q) => $q->whereNotIn('candidate_id', $datedJoinIds))
            ->when($jobOpeningId, function ($q) use ($jobOpeningId) {
                $q->whereHas('candidate', fn ($cq) => $cq->where('job_opening_id', $jobOpeningId));
            })
            ->pluck('candidate_id');

        return $candidateIds->merge($historyIds)->unique()->values();
    }

    private function offerIdsFromDates(int $year, ?int $month, ?int $jobOpeningId): Collection
    {
        $ids = collect();

        $offerDateQuery = Candidate::query()
            ->whereNotNull('offer_date')
            ->whereYear('offer_date', $year)
            ->when($month, fn ($q) => $q->whereMonth('offer_date', $month))
            ->when($jobOpeningId, fn ($q) => $q->where('job_opening_id', $jobOpeningId));

        $ids = $ids->merge($offerDateQuery->pluck('id'));

        $joinAsOfferQuery = Candidate::query()
            ->whereNotNull('joining_date')
            ->whereNull('offer_date')
            ->whereYear('joining_date', $year)
            ->when($month, fn ($q) => $q->whereMonth('joining_date', $month))
            ->when($jobOpeningId, fn ($q) => $q->where('job_opening_id', $jobOpeningId));

        return $ids->merge($joinAsOfferQuery->pluck('id'));
    }

    private function offerIdsFromStageHistory(
        int $year,
        ?int $month,
        Collection $excludeCandidateIds,
        ?int $jobOpeningId
    ): Collection {
        $ids = $this->stageIds();
        $candidateIds = collect();

        $months = $month ? [$month] : range(1, 12);

        foreach ($months as $monthNum) {
            $start = Carbon::create($year, $monthNum, 1)->startOfMonth();
            $end = $start->copy()->endOfMonth();

            if ($ids['offered']) {
                $candidateIds = $candidateIds->merge(
                    CandidateStageHistory::query()
                        ->where('to_stage_id', $ids['offered'])
                        ->whereBetween('created_at', [$start, $end])
                        ->when($excludeCandidateIds->isNotEmpty(), fn ($q) => $q->whereNotIn('candidate_id', $excludeCandidateIds))
                        ->when($jobOpeningId, function ($q) use ($jobOpeningId) {
                            $q->whereHas('candidate', fn ($cq) => $cq->where('job_opening_id', $jobOpeningId));
                        })
                        ->pluck('candidate_id')
                );
            }

            if ($ids['hired']) {
                $hiredEvents = CandidateStageHistory::query()
                    ->where('to_stage_id', $ids['hired'])
                    ->whereBetween('created_at', [$start, $end])
                    ->when($excludeCandidateIds->isNotEmpty(), fn ($q) => $q->whereNotIn('candidate_id', $excludeCandidateIds))
                    ->when($jobOpeningId, function ($q) use ($jobOpeningId) {
                        $q->whereHas('candidate', fn ($cq) => $cq->where('job_opening_id', $jobOpeningId));
                    })
                    ->get(['candidate_id', 'created_at']);

                foreach ($hiredEvents as $event) {
                    $hadPriorOffer = $ids['offered'] && CandidateStageHistory::query()
                        ->where('candidate_id', $event->candidate_id)
                        ->where('to_stage_id', $ids['offered'])
                        ->where('created_at', '<', $event->created_at)
                        ->exists();

                    if (! $hadPriorOffer) {
                        $candidateIds->push($event->candidate_id);
                    }
                }
            }
        }

        return $candidateIds->unique()->values();
    }

    public function monthlyJoinsForYear(int $year): array
    {
        $joins = array_fill(1, 12, 0);
        $ids = $this->stageIds();

        $fromJoinDate = Candidate::query()
            ->whereNotNull('joining_date')
            ->whereYear('joining_date', $year)
            ->when($ids['hired'], fn ($q) => $q->where('current_stage_id', $ids['hired']))
            ->selectRaw('MONTH(joining_date) as month_num, COUNT(*) as total')
            ->groupBy('month_num')
            ->pluck('total', 'month_num');

        foreach ($fromJoinDate as $month => $total) {
            $joins[(int) $month] += (int) $total;
        }

        if (! $ids['hired']) {
            return $joins;
        }

        $datedJoinIds = Candidate::whereNotNull('joining_date')->pluck('id');

        $rows = CandidateStageHistory::query()
            ->where('to_stage_id', $ids['hired'])
            ->whereYear('created_at', $year)
            ->when($datedJoinIds->isNotEmpty(), fn ($q) => $q->whereNotIn('candidate_id', $datedJoinIds))
            ->selectRaw('MONTH(created_at) as month_num, COUNT(DISTINCT candidate_id) as total')
            ->groupBy('month_num')
            ->pluck('total', 'month_num');

        foreach ($rows as $month => $total) {
            $joins[(int) $month] += (int) $total;
        }

        return $joins;
    }

    private function monthlyOffersFromStageHistory(int $year, array $ids, Collection $excludeCandidateIds): array
    {
        $offers = array_fill(1, 12, 0);

        if (! $ids['offered'] && ! $ids['hired']) {
            return $offers;
        }

        for ($month = 1; $month <= 12; $month++) {
            $start = Carbon::create($year, $month, 1)->startOfMonth();
            $end = $start->copy()->endOfMonth();
            $candidateIds = collect();

            if ($ids['offered']) {
                $candidateIds = $candidateIds->merge(
                    CandidateStageHistory::query()
                        ->where('to_stage_id', $ids['offered'])
                        ->whereBetween('created_at', [$start, $end])
                        ->when($excludeCandidateIds->isNotEmpty(), fn ($q) => $q->whereNotIn('candidate_id', $excludeCandidateIds))
                        ->pluck('candidate_id')
                );
            }

            if ($ids['hired']) {
                $hiredEvents = CandidateStageHistory::query()
                    ->where('to_stage_id', $ids['hired'])
                    ->whereBetween('created_at', [$start, $end])
                    ->when($excludeCandidateIds->isNotEmpty(), fn ($q) => $q->whereNotIn('candidate_id', $excludeCandidateIds))
                    ->get(['candidate_id', 'created_at']);

                foreach ($hiredEvents as $event) {
                    $hadPriorOffer = $ids['offered'] && CandidateStageHistory::query()
                        ->where('candidate_id', $event->candidate_id)
                        ->where('to_stage_id', $ids['offered'])
                        ->where('created_at', '<', $event->created_at)
                        ->exists();

                    if (! $hadPriorOffer) {
                        $candidateIds->push($event->candidate_id);
                    }
                }
            }

            $offers[$month] = $candidateIds->unique()->count();
        }

        return $offers;
    }

    public function departmentHiredCounts(int $businessId, ?int $hiredStageId): Collection
    {
        $hiredByDepartment = collect();

        if ($hiredStageId) {
            $hiredByDepartment = Candidate::query()
                ->join('job_openings', 'job_openings.id', '=', 'candidates.job_opening_id')
                ->join('categories', 'categories.id', '=', 'job_openings.department_id')
                ->where('categories.business_id', $businessId)
                ->where('categories.category_type', 'hrm_department')
                ->where('candidates.current_stage_id', $hiredStageId)
                ->selectRaw('categories.id, COUNT(candidates.id) as hired_count')
                ->groupBy('categories.id')
                ->pluck('hired_count', 'id');
        }

        return Category::query()
            ->where('business_id', $businessId)
            ->where('category_type', 'hrm_department')
            ->orderBy('name')
            ->get()
            ->map(function ($department) use ($hiredByDepartment) {
                $department->hired_count = (int) ($hiredByDepartment[$department->id] ?? 0);

                return $department;
            });
    }
}
