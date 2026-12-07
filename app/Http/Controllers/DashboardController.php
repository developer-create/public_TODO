<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\JobOpening;
use App\Models\Candidate;
use App\Models\Interview;
use App\Models\RecruitmentStage;
use App\Services\RecruitmentMetricsService;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\BusinessLocation;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        if (! auth()->user()->can('recruitment.dashboard')) {
            abort(403, 'Unauthorized action.');
        }

        $totalJobOpenings = JobOpening::count();
        $totalCandidates = Candidate::count();
        
        $screeningStageId = RecruitmentStage::where('name', 'Screening')->value('id');
        $offeredStageId = RecruitmentStage::where('name', 'Offered')->value('id');
        $hiredStageId = RecruitmentStage::where('name', 'Hired')->value('id');
        $rejectedStageId = RecruitmentStage::where('name', 'Rejected')->value('id');
        $interviewStageId = RecruitmentStage::where('name', 'Interview')->value('id');
        $openStageIds = RecruitmentStage::whereIn('name', ['Applied', 'Screening', 'Submissions'])->pluck('id');

        $screeningCandidates = Candidate::where('current_stage_id', $screeningStageId)->count();
        $offeredCandidates = Candidate::where('current_stage_id', $offeredStageId)->count();
        $hiredCandidates = Candidate::where('current_stage_id', $hiredStageId)->count();
        $rejectedCandidates = Candidate::where('current_stage_id', $rejectedStageId)->count();

        $metricsService = app(RecruitmentMetricsService::class);
        $offerFunnel = $metricsService->offerFunnelStats();
        $offersGiven = $offerFunnel['offers_given'];
        $offerPending = $offerFunnel['offer_pending'];
        $offerDeclined = $offerFunnel['offer_declined'];
        $offerAcceptanceRate = $offerFunnel['offer_acceptance_rate'];
        $joinedCandidates = $offerFunnel['joined'];

        $interviewsToday = Interview::whereDate('interview_date', Carbon::today())->count();

        $business_id = request()->session()->get('user.business_id');
        $departmentHiring = $metricsService->departmentHiredCounts($business_id, $hiredStageId);

        $timeToHire = DB::table('candidates')
            ->where('current_stage_id', $hiredStageId)
            ->select(DB::raw('AVG(DATEDIFF(updated_at, applied_date)) as avg_days'))
            ->first()->avg_days ?? 0;

        $avgTimeToHire = round((float) $timeToHire, 1);

        $avgDaysOpen = (float) (JobOpening::where('status', 'Open')
            ->selectRaw('AVG(DATEDIFF(NOW(), created_at)) as avg_days')
            ->value('avg_days') ?? 0);
        $avgDaysOpen = round($avgDaysOpen, 1);

        $candidateStatusOverview = [
            'Open' => $openStageIds->isNotEmpty()
                ? Candidate::whereIn('current_stage_id', $openStageIds)->count()
                : 0,
            'Interview' => $interviewStageId
                ? Candidate::where('current_stage_id', $interviewStageId)->count()
                : 0,
            'Offered' => $offersGiven,
            'Joined' => $joinedCandidates,
            'Rejected' => $rejectedCandidates,
        ];

        $allStages = RecruitmentStage::withCount('candidates')->orderBy('order')->get();
        $business_locations = BusinessLocation::forDropdown($business_id);

        return view('admin.dashboard', compact(
            'totalJobOpenings', 'totalCandidates', 'screeningCandidates',
            'interviewsToday', 'offeredCandidates', 'hiredCandidates',
            'rejectedCandidates', 'departmentHiring', 'timeToHire', 'allStages',
            'hiredStageId', 'avgTimeToHire', 'offerAcceptanceRate', 'avgDaysOpen',
            'candidateStatusOverview', 'offersGiven', 'offerPending', 'offerDeclined', 'joinedCandidates',
            'business_locations'
        ));
    }
}
