<?php

namespace App\Http\Controllers;

use App\Services\RecruitmentReportingService;
use Illuminate\Http\Request;

class RecruitmentSummaryController extends Controller
{
    public function index(Request $request, RecruitmentReportingService $reportingService)
    {
        if (! auth()->user()->can('recruitment.dashboard')) {
            abort(403, 'Unauthorized action.');
        }

        $reportYear = (int) $request->input('report_year', (int) date('Y'));
        if ($reportYear < 2000 || $reportYear > 2100) {
            $reportYear = (int) date('Y');
        }

        $monthlyReport = $reportingService->monthlyActivity($reportYear);
        $openingDateMatrix = $reportingService->openingDateCountMatrix($reportYear);
        $reportYears = $reportingService->availableYears();

        return view('admin.recruitment.summary', compact(
            'monthlyReport',
            'openingDateMatrix',
            'reportYear',
            'reportYears'
        ));
    }
}
