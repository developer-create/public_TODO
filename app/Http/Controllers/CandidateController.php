<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Candidate;
use App\Models\RecruitmentStage;
use App\Models\JobOpening;
use App\Services\RecruitmentScoringService;
use App\Services\RecruitmentMetricsService;
use App\Services\RecruitmentGoogleSheetSyncService;
use App\BusinessLocation;
use Illuminate\Support\Facades\Storage;

class CandidateController extends Controller
{
    protected RecruitmentScoringService $scoringService;

    public function __construct(RecruitmentScoringService $scoringService)
    {
        $this->scoringService = $scoringService;
    }

    public function index(Request $request, RecruitmentMetricsService $metricsService)
    {
        if (! auth()->user()->can('candidate.view')) {
            abort(403, 'Unauthorized action.');
        }

        $query = Candidate::with(['jobOpening', 'currentStage']);
        $reportFilterLabel = null;
        $activeSheet = trim((string) $request->input('sheet_name', ''));
        $activeConfigId = $request->filled('sheet_config_id') ? (int) $request->input('sheet_config_id') : null;

        if ($activeConfigId) {
            $query->where('sheet_config_id', $activeConfigId);
        }
        if ($activeSheet !== '') {
            $query->where('sheet_name', $activeSheet);
        }

        if ($request->filled('job_opening_id')) {
            $query->where('job_opening_id', $request->job_opening_id);
        }
        if ($request->filled('stage_id')) {
            $query->where('current_stage_id', $request->stage_id);
        }
        if ($request->filled('recommendation')) {
            $query->where('recommendation', $request->recommendation);
        }
        if ($request->filled('min_score')) {
            $query->where('total_score', '>=', (float) $request->min_score);
        }

        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $query->where(function ($q) use ($term) {
                $q->where('first_name', 'like', '%' . $term . '%')
                    ->orWhere('last_name', 'like', '%' . $term . '%')
                    ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ['%' . $term . '%']);
            });
        }

        if ($request->filled('report_metric') && $request->filled('report_year')) {
            $reportYear = (int) $request->input('report_year');
            $reportMonth = $request->filled('report_month') ? (int) $request->input('report_month') : null;
            $metric = (string) $request->input('report_metric');
            $jobOpeningId = $request->filled('job_opening_id') ? (int) $request->input('job_opening_id') : null;

            if ($reportYear >= 2000 && $reportYear <= 2100 && in_array($metric, ['calling', 'offers', 'joins'], true)) {
                $filteredIds = $metricsService->candidateIdsForSummaryMetric(
                    $metric,
                    $reportYear,
                    $reportMonth,
                    $jobOpeningId
                );

                $query->whereIn('id', $filteredIds->isEmpty() ? [-1] : $filteredIds);

                $reportFilterLabel = $metricsService->summaryFilterLabel(
                    $metric,
                    $reportYear,
                    $reportMonth,
                    $jobOpeningId
                );
            }
        }

        $candidates = $query->latest()->paginate(15)->withQueryString();
        $jobOpenings = JobOpening::where('status', 'Open')->get();
        $stages = RecruitmentStage::orderBy('order')->get();
        $recommendationBands = config('recruitment_scoring.recommendations', []);
        
        $business_id = request()->session()->get('user.business_id');
        $business_locations = BusinessLocation::forDropdown($business_id);

        $sheetSyncService = app(RecruitmentGoogleSheetSyncService::class);
        $sheetTabs = $sheetSyncService->getSheetTabsWithCounts();
        $totalAllCandidates = Candidate::count();
        $sheetSyncConfigs = $sheetSyncService->getAllConfigs();
        $sheetSyncConfig = $activeConfigId ? $sheetSyncService->getConfig($activeConfigId) : $sheetSyncConfigs->first();
        $appsScriptsByConfig = [];
        foreach ($sheetSyncConfigs as $cfg) {
            $appsScriptsByConfig[$cfg->id] = $sheetSyncService->getAppsScriptCode((int) $cfg->id);
        }

        return view('admin.candidates.index', compact(
            'candidates',
            'jobOpenings',
            'stages',
            'recommendationBands',
            'reportFilterLabel',
            'business_locations',
            'sheetTabs',
            'activeSheet',
            'activeConfigId',
            'totalAllCandidates',
            'sheetSyncConfig',
            'sheetSyncConfigs',
            'appsScriptsByConfig'
        ));
    }

    public function parseResume(Request $request, \App\Services\ResumeParserService $parser)
    {
        if (! auth()->user()->can('candidate.create') && ! auth()->user()->can('candidate.update')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'resume' => 'required|file|mimes:pdf,doc,docx|max:5120',
            'extracted_text' => 'nullable|string|max:200000',
        ]);

        try {
            $file = $request->file('resume');
            $ext = strtolower($file->getClientOriginalExtension());
            $clientText = trim((string) $request->input('extracted_text', ''));
            $rawText = $clientText !== ''
                ? $clientText
                : $parser->extractText($file->getRealPath(), $ext);

            $data = $parser->parseFields($rawText);

            // Last-resort name fallback from clean filename (e.g. "Shayan Khan.pdf")
            if (empty($data['first_name'])) {
                $baseName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                $baseName = trim(preg_replace('/\b(resume|cv|curriculum|vitae|final|updated|new|copy|\d+)\b/i', ' ', str_replace(['_', '-'], ' ', $baseName)));
                $baseName = preg_replace('/\s+/', ' ', $baseName);
                $parts = array_values(array_filter(explode(' ', $baseName), function ($w) {
                    return preg_match('/^[A-Za-z]{2,}$/', $w);
                }));
                if (count($parts) >= 1 && count($parts) <= 4) {
                    $data['first_name'] = ucfirst(strtolower(array_shift($parts)));
                    if (! empty($parts)) {
                        $data['last_name'] = ucwords(strtolower(implode(' ', $parts)));
                    }
                }
            }

            $filledCount = 0;
            foreach ($data as $val) {
                if (is_string($val) && trim($val) !== '') {
                    $filledCount++;
                }
            }

            return response()->json([
                'success' => true,
                'data' => $data,
                'filled_count' => $filledCount,
                'msg' => $filledCount > 0
                    ? "Auto-extracted {$filledCount} field(s) from the CV. Please review before saving."
                    : 'CV uploaded, but no readable text could be auto-extracted (scanned/image PDF). Please fill details manually.',
            ]);
        } catch (\Throwable $e) {
            \Log::error('Resume parse error: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'msg' => 'Could not parse CV automatically. You can still fill the form manually.',
            ], 422);
        }
    }

    public function store(Request $request)
    {
        if (! auth()->user()->can('candidate.create')) {
            abort(403, 'Unauthorized action.');
        }

        $validatedData = $request->validate([
            'job_opening_id' => 'required|exists:job_openings,id',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'mobile' => 'required|string|max:20',
            'current_location' => 'nullable|string',
            'total_experience' => 'nullable|string',
            'current_company' => 'nullable|string',
            'current_salary' => 'nullable|string',
            'expected_salary' => 'nullable|string',
            'notice_period' => 'nullable|string',
            'skills' => 'nullable|string',
            'linkedin_url' => 'nullable|url',
            'portfolio_url' => 'nullable|url',
            'cover_letter' => 'nullable|string',
            'resume' => 'nullable|file|max:5120',
            'current_stage_id' => 'nullable|exists:recruitment_stages,id'
        ]);

        $resumePath = null;
        if ($request->hasFile('resume')) {
            $file = $request->file('resume');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            
            $destinationPath = public_path('uploads/resumes');
            if (isset($_SERVER['DOCUMENT_ROOT'])) {
                $checkinPath = $_SERVER['DOCUMENT_ROOT'] . '/checkin/uploads/resumes';
                if (file_exists($_SERVER['DOCUMENT_ROOT'] . '/checkin')) {
                    if (!file_exists($_SERVER['DOCUMENT_ROOT'] . '/checkin/uploads')) {
                        @mkdir($_SERVER['DOCUMENT_ROOT'] . '/checkin/uploads', 0755, true);
                    }
                    if (!file_exists($checkinPath)) {
                        @mkdir($checkinPath, 0755, true);
                    }
                    $destinationPath = $checkinPath;
                }
            }
            
            $file->move($destinationPath, $filename);
            $resumePath = 'uploads/resumes/' . $filename;
        }

        $stageId = $request->current_stage_id;
        if (empty($stageId)) {
            $appliedStage = RecruitmentStage::where('name', 'Applied')->first() ?? RecruitmentStage::orderBy('order')->first();
            $stageId = $appliedStage ? $appliedStage->id : null;
        }

        $sheetTargetRaw = trim((string) $request->input('sheet_target', ''));
        $sheetConfigId = 1;
        $sheetNameVal = trim((string) $request->input('sheet_name', '')) ?: RecruitmentGoogleSheetSyncService::DEFAULT_SHEET_NAME;
        if ($sheetTargetRaw !== '' && strpos($sheetTargetRaw, '|') !== false) {
            [$cfgPart, $tabPart] = explode('|', $sheetTargetRaw, 2);
            $sheetConfigId = (int) $cfgPart ?: 1;
            $sheetNameVal = trim($tabPart) ?: $sheetNameVal;
        }

        $extraData = array_filter([
            'manager' => trim((string) $request->input('sheet_manager', '')),
            'recruiter' => trim((string) $request->input('sheet_recruiter', '')),
            'source' => trim((string) $request->input('sheet_source', '')),
            'open_date' => $request->filled('sheet_open_date') ? \Carbon\Carbon::parse($request->input('sheet_open_date'))->format('d-m-Y') : '',
            'interview_date' => $request->filled('sheet_interview_date') ? \Carbon\Carbon::parse($request->input('sheet_interview_date'))->format('d-m-Y') : '',
            'communication' => trim((string) $request->input('sheet_communication', '')),
            'comment' => trim((string) $request->input('sheet_comment', '')),
        ], fn ($v) => $v !== '');

        $candidate = Candidate::create([
            'job_opening_id' => $validatedData['job_opening_id'],
            'sheet_config_id' => $sheetConfigId,
            'sheet_name' => $sheetNameVal,
            'sheet_department' => trim((string) $request->input('sheet_department', '')) ?: $sheetNameVal,
            'sheet_extra_data' => $extraData,
            'first_name' => $validatedData['first_name'],
            'last_name' => $validatedData['last_name'],
            'email' => $validatedData['email'],
            'mobile' => $validatedData['mobile'],
            'current_location' => $validatedData['current_location'] ?? null,
            'total_experience' => $validatedData['total_experience'] ?? null,
            'current_company' => $validatedData['current_company'] ?? null,
            'current_salary' => $validatedData['current_salary'] ?? null,
            'expected_salary' => $validatedData['expected_salary'] ?? null,
            'notice_period' => $validatedData['notice_period'] ?? null,
            'skills' => $validatedData['skills'] ?? null,
            'linkedin_url' => $validatedData['linkedin_url'] ?? null,
            'portfolio_url' => $validatedData['portfolio_url'] ?? null,
            'cover_letter' => $validatedData['cover_letter'] ?? null,
            'resume_path' => $resumePath,
            'current_stage_id' => $stageId,
            'status' => 'Active',
            'applied_date' => $request->filled('applied_date') ? \Carbon\Carbon::parse($request->input('applied_date')) : now(),
            'offer_date' => $request->filled('offer_date') ? \Carbon\Carbon::parse($request->input('offer_date')) : null,
            'joining_date' => $request->filled('joining_date') ? \Carbon\Carbon::parse($request->input('joining_date')) : null,
        ]);

        if ($stageId) {
            $candidate->stageHistories()->create([
                'from_stage_id' => null,
                'to_stage_id' => $stageId,
                'notes' => 'Candidate added manually by Admin/HR.',
                'moved_by' => auth()->id() ?? 1,
            ]);
        }

        $candidate->activityLogs()->create([
            'action' => 'Candidate Created',
            'description' => 'Candidate created manually by Admin/HR.',
            'user_id' => auth()->id() ?? 1
        ]);

        // Push new candidate to the exact Google Sheet department tab
        $pushResult = app(RecruitmentGoogleSheetSyncService::class)->pushCandidateUpsert($candidate);

        // Notify Admin / HR about new candidate
        $hrAdminIds = \App\User::where('business_id', request()->session()->get('user.business_id', 1))
            ->whereNull('deleted_at')->where('status', 'active')->whereIn('roleId', [1, 14])->pluck('id')->toArray();
        \App\Notifications\PortalActivityNotification::sendToUsers(
            $hrAdminIds,
            '<strong>New Candidate:</strong> ' . e(trim($candidate->first_name . ' ' . $candidate->last_name)) . ' added to ' . e($candidate->sheet_name ?: 'Recruitment') . '.',
            route('admin.candidates.show', $candidate->id),
            'fas fa-user-plus bg-aqua',
            'recruitment',
            auth()->id()
        );
        $flashMsg = ! empty($pushResult['pushed'])
            ? 'Candidate added successfully and synced to Google Sheet (Row #' . ($pushResult['row_number'] ?? '') . ').'
            : 'Candidate added locally. Google Sheet push note: ' . ($pushResult['reason'] ?? 'Not connected yet.');

        return redirect()->route('admin.candidates.index', array_filter([
            'sheet_config_id' => $candidate->sheet_config_id,
            'sheet_name' => $candidate->sheet_name,
        ]))->with('success', $flashMsg);
    }

    public function pipeline()
    {
        if (! auth()->user()->can('candidate.view')) {
            abort(403, 'Unauthorized action.');
        }

        $stages = RecruitmentStage::with(['candidates' => function($q) {
            $q->with('jobOpening');
        }])->orderBy('order')->get();

        return view('admin.candidates.pipeline', compact('stages'));
    }

    public function show(Candidate $candidate)
    {
        if (! auth()->user()->can('candidate.view')) {
            abort(403, 'Unauthorized action.');
        }

        $candidate->load([
            'stageHistories.fromStage',
            'stageHistories.toStage',
            'stageHistories.mover',
            'interviews',
            'notes.adder',
            'documents.uploader',
            'evaluations.evaluator',
            'evaluations.interview',
            'mandatoryChecks',
        ]);
        $stages = RecruitmentStage::orderBy('order')->get();
        $scoringCriteria = $this->scoringService->criteria();
        $mandatoryChecks = config('recruitment_scoring.mandatory_checks', []);
        $checkStatuses = config('recruitment_scoring.check_statuses', []);
        $suggestedStages = config('recruitment_scoring.suggested_stages', []);
        $recommendationBands = config('recruitment_scoring.recommendations', []);
        $mandatoryCheckRecord = $candidate->mandatoryChecks ?: new \App\Models\CandidateMandatoryCheck(['candidate_id' => $candidate->id]);
        
        $business_id = request()->session()->get('user.business_id');
        $business_locations = BusinessLocation::forDropdown($business_id);
        $jobOpenings = JobOpening::where('status', 'Open')->get();

        return view('admin.candidates.show', compact(
            'candidate',
            'stages',
            'scoringCriteria',
            'mandatoryChecks',
            'checkStatuses',
            'suggestedStages',
            'recommendationBands',
            'mandatoryCheckRecord',
            'business_locations',
            'jobOpenings'
        ));
    }

    public function edit(Candidate $candidate)
    {
        if (! auth()->user()->can('candidate.update')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');
        $business_locations = BusinessLocation::forDropdown($business_id);
        $jobOpenings = JobOpening::where('status', 'Open')->get();
        $sheetTabs = app(RecruitmentGoogleSheetSyncService::class)->getSheetTabsWithCounts();

        return view('admin.candidates.edit', compact('candidate', 'business_locations', 'jobOpenings', 'sheetTabs'));
    }

    public function update(Request $request, Candidate $candidate)
    {
        if (! auth()->user()->can('candidate.update')) {
            abort(403, 'Unauthorized action.');
        }

        $validatedData = $request->validate([
            'job_opening_id' => 'required|exists:job_openings,id',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'mobile' => 'required|string|max:20',
            'current_location' => 'nullable|string|max:255',
            'total_experience' => 'nullable|string|max:255',
            'current_company' => 'nullable|string|max:255',
            'current_salary' => 'nullable|string|max:255',
            'expected_salary' => 'nullable|string|max:255',
            'notice_period' => 'nullable|string|max:255',
            'skills' => 'nullable|string',
            'linkedin_url' => 'nullable|url|max:255',
            'portfolio_url' => 'nullable|url|max:255',
            'cover_letter' => 'nullable|string',
            'resume' => 'nullable|file|mimes:pdf,doc,docx|max:5120',
        ]);

        $resumePath = $candidate->resume_path;
        if ($request->hasFile('resume')) {
            $file = $request->file('resume');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            
            $destinationPath = public_path('uploads/resumes');
            if (isset($_SERVER['DOCUMENT_ROOT'])) {
                $checkinPath = $_SERVER['DOCUMENT_ROOT'] . '/checkin/uploads/resumes';
                if (file_exists($_SERVER['DOCUMENT_ROOT'] . '/checkin')) {
                    if (!file_exists($_SERVER['DOCUMENT_ROOT'] . '/checkin/uploads')) {
                        @mkdir($_SERVER['DOCUMENT_ROOT'] . '/checkin/uploads', 0755, true);
                    }
                    if (!file_exists($checkinPath)) {
                        @mkdir($checkinPath, 0755, true);
                    }
                    $destinationPath = $checkinPath;
                }
            }
            
            $file->move($destinationPath, $filename);
            $resumePath = 'uploads/resumes/' . $filename;
        }

        $existingExtra = is_array($candidate->sheet_extra_data) ? $candidate->sheet_extra_data : [];
        $updatedExtra = array_merge($existingExtra, [
            'manager' => trim((string) $request->input('sheet_manager', $existingExtra['manager'] ?? '')),
            'recruiter' => trim((string) $request->input('sheet_recruiter', $existingExtra['recruiter'] ?? '')),
            'source' => trim((string) $request->input('sheet_source', $existingExtra['source'] ?? '')),
            'open_date' => $request->filled('sheet_open_date') ? \Carbon\Carbon::parse($request->input('sheet_open_date'))->format('d-m-Y') : ($existingExtra['open_date'] ?? ''),
            'interview_date' => $request->filled('sheet_interview_date') ? \Carbon\Carbon::parse($request->input('sheet_interview_date'))->format('d-m-Y') : ($existingExtra['interview_date'] ?? ''),
            'communication' => trim((string) $request->input('sheet_communication', $existingExtra['communication'] ?? '')),
            'comment' => trim((string) $request->input('sheet_comment', $existingExtra['comment'] ?? '')),
        ]);
        $updatedExtra = array_filter($updatedExtra, fn ($v) => $v !== '');

        $sheetConfigId = $candidate->sheet_config_id;
        $sheetNameVal = $candidate->sheet_name;
        $sheetTargetRaw = trim((string) $request->input('sheet_target', ''));
        if ($sheetTargetRaw !== '' && strpos($sheetTargetRaw, '|') !== false) {
            [$cfgPart, $tabPart] = explode('|', $sheetTargetRaw, 2);
            $sheetConfigId = (int) $cfgPart ?: $sheetConfigId;
            $sheetNameVal = trim($tabPart) ?: $sheetNameVal;
        }

        $candidate->update([
            'job_opening_id' => $validatedData['job_opening_id'],
            'sheet_config_id' => $sheetConfigId,
            'sheet_name' => $sheetNameVal,
            'sheet_department' => trim((string) $request->input('sheet_department', $candidate->sheet_department ?? '')) ?: $candidate->sheet_department,
            'sheet_extra_data' => $updatedExtra,
            'first_name' => $validatedData['first_name'],
            'last_name' => $validatedData['last_name'],
            'email' => $validatedData['email'],
            'mobile' => $validatedData['mobile'],
            'current_location' => $validatedData['current_location'] ?? null,
            'total_experience' => $validatedData['total_experience'] ?? null,
            'current_company' => $validatedData['current_company'] ?? null,
            'current_salary' => $validatedData['current_salary'] ?? null,
            'expected_salary' => $validatedData['expected_salary'] ?? null,
            'notice_period' => $validatedData['notice_period'] ?? null,
            'skills' => $validatedData['skills'] ?? null,
            'linkedin_url' => $validatedData['linkedin_url'] ?? null,
            'portfolio_url' => $validatedData['portfolio_url'] ?? null,
            'cover_letter' => $validatedData['cover_letter'] ?? null,
            'resume_path' => $resumePath,
            'applied_date' => $request->filled('applied_date') ? \Carbon\Carbon::parse($request->input('applied_date')) : $candidate->applied_date,
            'offer_date' => $request->filled('offer_date') ? \Carbon\Carbon::parse($request->input('offer_date')) : $candidate->offer_date,
            'joining_date' => $request->filled('joining_date') ? \Carbon\Carbon::parse($request->input('joining_date')) : $candidate->joining_date,
        ]);

        $candidate->activityLogs()->create([
            'action' => 'Candidate Updated',
            'description' => 'Candidate details updated manually by Admin/HR.',
            'user_id' => auth()->id() ?? 1
        ]);

        // Push update to the exact Google Sheet tab & row
        $pushResult = app(RecruitmentGoogleSheetSyncService::class)->pushCandidateUpsert($candidate->fresh());
        $flashMsg = ! empty($pushResult['pushed'])
            ? 'Candidate updated successfully and synced to Google Sheet (Row #' . ($pushResult['row_number'] ?? '') . ').'
            : 'Candidate updated locally. Google Sheet push note: ' . ($pushResult['reason'] ?? 'Not connected yet.');

        return redirect()->route('admin.candidates.index', array_filter([
            'sheet_config_id' => $candidate->sheet_config_id,
            'sheet_name' => $candidate->sheet_name,
        ]))->with('success', $flashMsg);
    }

    public function moveStage(Request $request, $id)
    {
        if (! auth()->user()->can('candidate.update')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'stage_id' => 'required|exists:recruitment_stages,id',
            'notes' => 'nullable|string'
        ]);

        $candidate = Candidate::findOrFail($id);
        $oldStageId = $candidate->current_stage_id;
        $newStageId = $request->stage_id;

        if ($oldStageId != $newStageId) {
            $candidate->update(['current_stage_id' => $newStageId]);

            // Calculate duration in old stage
            $lastHistory = $candidate->stageHistories()->latest()->first();
            $durationMinutes = 0;
            if ($lastHistory) {
                $durationMinutes = now()->diffInMinutes($lastHistory->created_at);
            }

            $candidate->stageHistories()->create([
                'from_stage_id' => $oldStageId,
                'to_stage_id' => $newStageId,
                'notes' => $request->notes,
                'moved_by' => auth()->id() ?? 1,
                'duration_minutes' => $durationMinutes
            ]);

            $candidate->activityLogs()->create([
                'action' => 'Stage Changed',
                'description' => 'Candidate moved to a new stage.',
                'user_id' => auth()->id() ?? 1
            ]);
            
            $stageName = RecruitmentStage::find($newStageId)->name;
            if ($stageName == 'Hired' || $stageName == 'Rejected' || $stageName == 'Archived') {
                $candidate->update(['status' => $stageName]);
            }

            // Sync stage change back to Google Sheet
            app(RecruitmentGoogleSheetSyncService::class)->pushCandidateUpsert($candidate->fresh());

            $hrAdminIds = \App\User::where('business_id', request()->session()->get('user.business_id', 1))
                ->whereNull('deleted_at')->where('status', 'active')->whereIn('roleId', [1, 14])->pluck('id')->toArray();
            \App\Notifications\PortalActivityNotification::sendToUsers(
                $hrAdminIds,
                '<strong>Recruitment Update:</strong> ' . e(trim($candidate->first_name . ' ' . $candidate->last_name)) . ' moved to <em>' . e($stageName) . '</em>.',
                route('admin.candidates.show', $candidate->id),
                'fas fa-exchange-alt bg-yellow',
                'recruitment',
                auth()->id()
            );
        }

        return redirect()->back()->with('success', 'Candidate stage updated successfully.');
    }

    public function addNote(Request $request, $id)
    {
        if (! auth()->user()->can('candidate.update')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate(['note' => 'required|string']);
        
        $candidate = Candidate::findOrFail($id);
        $candidate->notes()->create([
            'note' => $request->note,
            'added_by' => auth()->id() ?? 1
        ]);

        return redirect()->back()->with('success', 'Note added successfully.');
    }

    public function uploadDocument(Request $request, $id)
    {
        if (! auth()->user()->can('candidate.update')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'document_name' => 'required|string|max:255',
            'file' => 'required|file|max:5120'
        ]);

        $candidate = Candidate::findOrFail($id);
        $filePath = null;
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            
            $destinationPath = public_path('uploads/candidate_documents');
            if (isset($_SERVER['DOCUMENT_ROOT'])) {
                $checkinPath = $_SERVER['DOCUMENT_ROOT'] . '/checkin/uploads/candidate_documents';
                if (file_exists($_SERVER['DOCUMENT_ROOT'] . '/checkin')) {
                    if (!file_exists($_SERVER['DOCUMENT_ROOT'] . '/checkin/uploads')) {
                        @mkdir($_SERVER['DOCUMENT_ROOT'] . '/checkin/uploads', 0755, true);
                    }
                    if (!file_exists($checkinPath)) {
                        @mkdir($checkinPath, 0755, true);
                    }
                    $destinationPath = $checkinPath;
                }
            }
            
            $file->move($destinationPath, $filename);
            $filePath = 'uploads/candidate_documents/' . $filename;
        }

        $candidate->documents()->create([
            'document_name' => $request->document_name,
            'file_path' => $filePath,
            'uploaded_by' => auth()->id() ?? 1
        ]);

        return redirect()->back()->with('success', 'Document uploaded successfully.');
    }

    public function destroy($id)
    {
        if (! auth()->user()->can('candidate.delete')) {
            abort(403, 'Unauthorized action.');
        }

        $candidate = Candidate::findOrFail($id);

        // Delete candidate resume if exists
        if ($candidate->resume_path) {
            $resumeFullPath = public_path($candidate->resume_path);
            if (file_exists($resumeFullPath)) {
                @unlink($resumeFullPath);
            } else {
                Storage::disk('public')->delete($candidate->resume_path);
            }
        }

        // Delete other candidate documents if exist
        foreach ($candidate->documents as $document) {
            if ($document->file_path) {
                $docFullPath = public_path($document->file_path);
                if (file_exists($docFullPath)) {
                    @unlink($docFullPath);
                } else {
                    Storage::disk('public')->delete($document->file_path);
                }
            }
        }

        // Push deletion to the exact Google Sheet tab & row before deleting locally
        app(RecruitmentGoogleSheetSyncService::class)->pushCandidateDelete($candidate);

        $candidate->delete();

        return redirect()->route('admin.candidates.index')->with('success', 'Candidate deleted successfully.');
    }

    public function storeEvaluation(Request $request, $id)
    {
        if (! auth()->user()->can('candidate.update')) {
            abort(403, 'Unauthorized action.');
        }

        $candidate = Candidate::findOrFail($id);
        $rules = [];

        foreach ($this->scoringService->criteria() as $field => $meta) {
            $rules[$field] = 'required|integer|min:0|max:'.$meta['max'];
        }

        $rules['interview_id'] = 'nullable|exists:interviews,id';
        $rules['notes'] = 'nullable|string';

        $validated = $request->validate($rules);
        $scores = $this->scoringService->validateScores($validated);
        $totalScore = $this->scoringService->calculateTotalScore($scores);
        $recommendation = $this->scoringService->getRecommendation($totalScore);

        $evaluation = $candidate->evaluations()->create(array_merge($scores, [
            'interview_id' => $request->interview_id,
            'evaluator_id' => auth()->id(),
            'total_score' => $totalScore,
            'recommendation' => $recommendation,
            'notes' => $request->notes,
        ]));

        $this->scoringService->syncCandidateSummary($candidate, $totalScore, $recommendation);

        $candidate->activityLogs()->create([
            'action' => 'Candidate Evaluated',
            'description' => 'Score: '.$totalScore.'/100 — '.$recommendation,
            'user_id' => auth()->id() ?? 1,
        ]);

        return redirect()->back()->with('success', 'Candidate evaluation saved. Total score: '.$totalScore.' ('.$recommendation.')');
    }

    public function updateMandatoryChecks(Request $request, $id)
    {
        if (! auth()->user()->can('candidate.update')) {
            abort(403, 'Unauthorized action.');
        }

        $candidate = Candidate::findOrFail($id);
        $checkFields = array_keys(config('recruitment_scoring.mandatory_checks', []));
        $allowedStatuses = array_keys(config('recruitment_scoring.check_statuses', []));

        $rules = ['notes' => 'nullable|string'];
        foreach ($checkFields as $field) {
            $rules[$field] = 'required|in:'.implode(',', $allowedStatuses);
        }

        $validated = $request->validate($rules);
        $validated['updated_by'] = auth()->id();

        $candidate->mandatoryChecks()->updateOrCreate(
            ['candidate_id' => $candidate->id],
            $validated
        );

        $candidate->activityLogs()->create([
            'action' => 'Mandatory Checks Updated',
            'description' => 'Background and verification checks were updated.',
            'user_id' => auth()->id() ?? 1,
        ]);

        return redirect()->back()->with('success', 'Mandatory checks updated successfully.');
    }
}
