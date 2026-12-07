<?php

namespace App\Http\Controllers;

use App\Category;
use App\Exports\CandidatesImportTemplateExport;
use App\Models\Candidate;
use App\Models\JobOpening;
use App\Models\RecruitmentStage;
use App\Services\RecruitmentGoogleSheetSyncService;
use App\User;
use Carbon\Carbon;
use Excel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ImportCandidatesController extends Controller
{
    /**
     * Column header aliases (Google Sheet / Excel friendly).
     */
    private const COLUMN_ALIASES = [
        'job_opening' => ['job opening', 'job title', 'position', 'job applied', 'vacancy', 'designation', 'post', 'job'],
        'department' => ['department', 'dept', 'division'],
        'first_name' => ['first name', 'firstname', 'fname'],
        'last_name' => ['last name', 'lastname', 'lname', 'surname'],
        'full_name' => ['name', 'candidate name', 'applicant name', 'full name', 'employee name'],
        'email' => ['email', 'email id', 'e-mail', 'mail id', 'mail'],
        'mobile' => ['mobile', 'phone', 'contact', 'mobile no', 'phone number', 'contact no', 'mobile number', 'whatsapp', 'contact number'],
        'current_location' => ['current location', 'location', 'city', 'address', 'place'],
        'total_experience' => ['total experience', 'experience', 'exp', 'years of experience', 'work experience'],
        'current_company' => ['current company', 'company', 'organisation', 'organization', 'employer', 'present company'],
        'current_salary' => ['current salary', 'ctc', 'present salary', 'current ctc', 'in hand salary', 'in-hand salary', 'inhand salary'],
        'expected_salary' => ['expected salary', 'expected ctc', 'salary expected'],
        'notice_period' => ['notice period', 'notice', 'np'],
        'skills' => ['skills', 'skill set', 'technical skills', 'key skills', 'source'],
        'linkedin_url' => ['linkedin', 'linkedin url', 'linkedin profile'],
        'portfolio_url' => ['portfolio', 'portfolio url', 'website'],
        'cover_letter' => ['cover letter', 'remarks', 'remark', 'notes', 'comments', 'description', 'communication'],
        'stage' => ['stage', 'current stage', 'recruitment stage', 'pipeline stage', 'candidate stage', 'status'],
        'applied_date' => ['applied date', 'application date', 'date applied', 'apply date', 'calling date'],
        'offer_date' => ['offer date', 'offerdate', 'date of offer', 'offered date'],
        'joining_date' => ['joining date', 'join date', 'date of joining', 'joined date', 'start date'],
        'qualification' => ['qualification', 'education', 'degree', 'qualifications'],
    ];

    /**
     * Tracker status values mapped to recruitment stage names.
     */
    private const TRACKER_STATUS_MAP = [
        'open' => 'Applied',
        'interview' => 'Interview',
        'offered' => 'Offered',
        'joined' => 'Hired',
        'rejected' => 'Rejected',
    ];

    /**
     * Fixed column order when file has no recognizable header row.
     */
    private const FIXED_COLUMNS = [
        'job_opening', 'first_name', 'last_name', 'email', 'mobile',
        'current_location', 'total_experience', 'current_company', 'current_salary',
        'expected_salary', 'notice_period', 'skills', 'linkedin_url', 'portfolio_url',
        'cover_letter', 'stage', 'applied_date',
    ];

    public function index()
    {
        if (! auth()->user()->can('candidate.create')) {
            abort(403, 'Unauthorized action.');
        }

        $zip_loaded = extension_loaded('zip');
        $jobOpenings = JobOpening::where('status', 'Open')->orderBy('title')->get();
        $stages = RecruitmentStage::orderBy('order')->get();
        $business_id = request()->session()->get('user.business_id');
        $business_locations = \App\BusinessLocation::forDropdown($business_id);
        $sheetTabs = app(RecruitmentGoogleSheetSyncService::class)->getSheetTabsWithCounts();
        $reqCfg = request()->input('sheet_config_id');
        $reqSheet = trim((string) request()->input('sheet_name', ''));
        $selectedSheetTarget = (! empty($reqCfg) && $reqSheet !== '') ? ($reqCfg . '|' . $reqSheet) : '';

        return view('admin.candidates.import', [
            'zip_loaded' => $zip_loaded,
            'jobOpenings' => $jobOpenings,
            'stages' => $stages,
            'business_locations' => $business_locations,
            'sheetTabs' => $sheetTabs,
            'selectedSheetTarget' => $selectedSheetTarget,
        ]);
    }

    public function storeBulk(Request $request)
    {
        if (! auth()->user()->can('candidate.create')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'sheet_target' => 'required|string',
            'job_opening_id' => 'required|exists:job_openings,id',
            'current_stage_id' => 'nullable|exists:recruitment_stages,id',
            'current_location' => 'nullable|string|max:255',
            'candidates' => 'required|array|min:1',
        ]);

        [$sheetConfigId, $sheetNameVal] = $this->parseSheetTarget((string) $request->input('sheet_target'));
        $sheetDepartment = trim((string) $request->input('sheet_department', '')) ?: $sheetNameVal;
        $syncService = app(RecruitmentGoogleSheetSyncService::class);

        $defaultJobOpeningId = $request->filled('job_opening_id') ? (int) $request->input('job_opening_id') : null;
        $stageId = $request->input('current_stage_id');
        if (empty($stageId)) {
            $defaultStage = RecruitmentStage::orderBy('order')->first();
            $stageId = $defaultStage ? $defaultStage->id : null;
        }
        $defaultLocation = trim((string) $request->input('current_location', ''));

        $rows = $request->input('candidates', []);
        $resumes = $request->file('resumes', []);
        $created = 0;
        $skipped = 0;

        $destinationPath = public_path('uploads/resumes');
        if (! file_exists($destinationPath)) {
            @mkdir($destinationPath, 0755, true);
        }

        foreach ($rows as $idx => $row) {
            if (! is_array($row)) {
                continue;
            }
            $rowJobOpeningId = ! empty($row['job_opening_id']) ? (int) $row['job_opening_id'] : $defaultJobOpeningId;
            if (empty($rowJobOpeningId)) {
                continue;
            }
            $firstName = trim((string) ($row['first_name'] ?? ''));
            $lastName = trim((string) ($row['last_name'] ?? ''));
            $email = trim((string) ($row['email'] ?? ''));
            $mobile = trim((string) ($row['mobile'] ?? ''));

            if ($firstName === '' && $email === '' && $mobile === '') {
                continue;
            }
            if ($firstName === '') {
                $firstName = 'Candidate';
            }
            if ($lastName === '') {
                $lastName = '-';
            }
            if ($email === '') {
                $slug = preg_replace('/\D+/', '', $mobile) ?: uniqid();
                $email = 'candidate_'.$slug.'@recruitment.local';
            }

            $exists = Candidate::where('sheet_config_id', $sheetConfigId)
                ->where('sheet_name', $sheetNameVal)
                ->where('job_opening_id', $rowJobOpeningId)
                ->where('email', $email)
                ->exists();
            if ($exists) {
                $skipped++;
                continue;
            }

            $resumePath = null;
            if (! empty($resumes[$idx]) && $resumes[$idx]->isValid()) {
                $file = $resumes[$idx];
                $filename = time().'_'.uniqid().'.'.$file->getClientOriginalExtension();
                $file->move($destinationPath, $filename);
                $resumePath = 'resumes/'.$filename;
            }

            $cand = Candidate::create([
                'job_opening_id' => $rowJobOpeningId,
                'sheet_config_id' => $sheetConfigId,
                'sheet_name' => $sheetNameVal,
                'sheet_department' => $sheetDepartment,
                'current_stage_id' => $stageId,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $email,
                'mobile' => $mobile !== '' ? $mobile : '0000000000',
                'current_location' => ! empty($row['current_location']) ? trim((string) $row['current_location']) : ($defaultLocation ?: null),
                'total_experience' => ! empty($row['total_experience']) ? trim((string) $row['total_experience']) : null,
                'current_company' => ! empty($row['current_company']) ? trim((string) $row['current_company']) : null,
                'skills' => ! empty($row['skills']) ? trim((string) $row['skills']) : null,
                'linkedin_url' => ! empty($row['linkedin_url']) ? trim((string) $row['linkedin_url']) : null,
                'portfolio_url' => ! empty($row['portfolio_url']) ? trim((string) $row['portfolio_url']) : null,
                'cover_letter' => ! empty($row['cover_letter']) ? trim((string) $row['cover_letter']) : null,
                'resume_path' => $resumePath,
                'applied_date' => now(),
            ]);
            $syncService->pushCandidateUpsert($cand);
            $created++;
        }

        $msg = "{$created} candidate(s) uploaded to \"{$sheetNameVal}\" and synced with Google Sheet.";
        if ($skipped > 0) {
            $msg .= " {$skipped} duplicate(s) skipped.";
        }

        return redirect()->route('admin.candidates.index', [
            'sheet_config_id' => $sheetConfigId,
            'sheet_name' => $sheetNameVal,
        ])->with('success', $msg);
    }

    private function parseSheetTarget(string $raw): array
    {
        if (strpos($raw, '|') !== false) {
            [$cfg, $name] = explode('|', $raw, 2);
            return [(int) $cfg ?: 1, trim($name) ?: RecruitmentGoogleSheetSyncService::DEFAULT_SHEET_NAME];
        }
        return [1, trim($raw) ?: RecruitmentGoogleSheetSyncService::DEFAULT_SHEET_NAME];
    }

    public function downloadTemplate()
    {
        if (! auth()->user()->can('candidate.create')) {
            abort(403, 'Unauthorized action.');
        }

        $filename = 'recruitment_candidates_import_template_' . date('Y-m-d') . '.xlsx';

        return Excel::download(new CandidatesImportTemplateExport, $filename);
    }

    public function store(Request $request)
    {
        if (! auth()->user()->can('candidate.create')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'sheet_target' => 'required|string',
            'candidates_file' => 'required|file|mimes:xlsx,xls,csv,txt',
        ]);

        ini_set('max_execution_time', 0);

        try {
            [$sheetConfigId, $sheetNameVal] = $this->parseSheetTarget((string) $request->input('sheet_target'));
            $parsed = Excel::toArray([], $request->file('candidates_file'));
            $result = $this->importFromParsedSheets($parsed, auth()->id() ?? 1, $sheetConfigId, $sheetNameVal);

            $message = "{$result['imported']} candidate(s) imported into \"{$sheetNameVal}\" successfully.";
            if ($result['skipped'] > 0) {
                $message .= " {$result['skipped']} duplicate(s) skipped.";
            }
            if (! empty($result['errors'])) {
                $message .= ' Some rows had errors: ' . implode(' | ', array_slice($result['errors'], 0, 5));
                if (count($result['errors']) > 5) {
                    $message .= ' ...and ' . (count($result['errors']) - 5) . ' more.';
                }

                return redirect()->route('admin.candidates.import', [
                    'sheet_config_id' => $sheetConfigId,
                    'sheet_name' => $sheetNameVal,
                ])->with('warning', $message);
            }

            return redirect()->route('admin.candidates.index', [
                'sheet_config_id' => $sheetConfigId,
                'sheet_name' => $sheetNameVal,
            ])->with('success', $message);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Import failed: ' . $e->getMessage());
        }
    }

    /**
     * Import candidates from a file path (CLI / scripts).
     */
    public function importFromPath(string $path, int $userId = 1): array
    {
        if (! is_readable($path)) {
            throw new \InvalidArgumentException("File not readable: {$path}");
        }

        ini_set('max_execution_time', 0);

        $parsed = Excel::toArray([], $path);

        return $this->importFromParsedSheets($parsed, $userId);
    }

    /**
     * Backfill offer_date and joining_date for already-imported candidates from tracker Excel.
     */
    public function backfillDatesFromPath(string $path): array
    {
        if (! is_readable($path)) {
            throw new \InvalidArgumentException("File not readable: {$path}");
        }

        ini_set('max_execution_time', 0);

        $parsed = Excel::toArray([], $path);
        [$headerRow, $columnMap, $dataRows, $trackerMode] = $this->resolveWorkbookLayout($parsed);

        if (count($dataRows) === 0) {
            throw new \RuntimeException('File is empty or has no data rows.');
        }

        $jobOpenings = JobOpening::pluck('id', 'title')->mapWithKeys(fn ($id, $title) => [
            $this->normalizeHeader($title) => $id,
        ]);

        $stages = RecruitmentStage::pluck('id', 'name');
        $offeredStageId = $stages['Offered'] ?? null;
        $hiredStageId = $stages['Hired'] ?? null;

        $updated = 0;
        $notFound = 0;
        $skipped = 0;

        DB::beginTransaction();

        try {
            foreach ($dataRows as $row) {
                $record = $this->mapRowToRecord($row, $columnMap);

                if ($this->isRowEmpty($record)) {
                    continue;
                }

                $jobTitle = trim((string) ($record['job_opening'] ?? ''));
                $mobile = $this->normalizeMobile($record['mobile'] ?? '');

                if ($jobTitle === '' || $mobile === '') {
                    continue;
                }

                $jobOpeningId = $jobOpenings[$this->normalizeHeader($jobTitle)] ?? null;
                if (! $jobOpeningId) {
                    $notFound++;
                    continue;
                }

                $candidate = Candidate::where('job_opening_id', $jobOpeningId)
                    ->where('mobile', $mobile)
                    ->first();

                if (! $candidate) {
                    $notFound++;
                    continue;
                }

                $offerDate = $this->parseDate($record['offer_date'] ?? null);
                $joiningDate = $this->parseDate($record['joining_date'] ?? null);

                if (! $offerDate && ! $joiningDate) {
                    $skipped++;
                    continue;
                }

                $candidate->offer_date = $offerDate ?? $candidate->offer_date;
                $candidate->joining_date = $joiningDate ?? $candidate->joining_date;
                $candidate->save();

                $this->syncImportStageHistories(
                    $candidate,
                    (int) $candidate->current_stage_id,
                    $candidate->offer_date,
                    $candidate->joining_date,
                    $offeredStageId,
                    $hiredStageId,
                    1,
                    true
                );

                $updated++;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return [
            'updated' => $updated,
            'not_found' => $notFound,
            'skipped' => $skipped,
            'tracker_mode' => $trackerMode,
            'header' => $headerRow,
        ];
    }

    private function importFromParsedSheets(array $sheets, int $userId, ?int $sheetConfigId = null, ?string $sheetNameVal = null): array
    {
        [$headerRow, $columnMap, $dataRows, $trackerMode] = $this->resolveWorkbookLayout($sheets);

        if (count($dataRows) === 0) {
            throw new \RuntimeException('File is empty or has no data rows.');
        }

        return $this->processImportRows($dataRows, $columnMap, $userId, $trackerMode, $headerRow, $sheetConfigId, $sheetNameVal);
    }

    /**
     * @return array{0: array, 1: array, 2: array, 3: bool}
     */
    private function resolveWorkbookLayout(array $sheets): array
    {
        $trackerLayout = $this->detectTrackerLayout($sheets);
        if ($trackerLayout !== null) {
            return $trackerLayout;
        }

        $rows = $sheets[0] ?? [];
        if (count($rows) < 2) {
            return [[], [], [], false];
        }

        $headerRow = array_map(fn ($v) => $this->normalizeHeader($v), $rows[0]);
        $columnMap = $this->resolveColumnMap($headerRow);

        return [$headerRow, $columnMap, array_slice($rows, 1), false];
    }

    /**
     * @return array{0: array, 1: array, 2: array, 3: bool}|null
     */
    private function detectTrackerLayout(array $sheets): ?array
    {
        foreach ($sheets as $rows) {
            if (! is_array($rows) || count($rows) < 4) {
                continue;
            }

            foreach ($rows as $index => $row) {
                if (! is_array($row)) {
                    continue;
                }

                $headerRow = array_map(fn ($v) => $this->normalizeHeader($v), $row);
                $hasCandidate = in_array('candidate name', $headerRow, true);
                $hasPosition = in_array('position', $headerRow, true);
                $hasContact = in_array('contact', $headerRow, true) || in_array('mobile', $headerRow, true);

                if (! $hasCandidate || ! $hasPosition) {
                    continue;
                }

                $columnMap = $this->resolveColumnMap($headerRow);
                if (! isset($columnMap['full_name'], $columnMap['job_opening'])) {
                    continue;
                }

                if (! $hasContact && ! isset($columnMap['mobile'])) {
                    continue;
                }

                return [$headerRow, $columnMap, array_slice($rows, $index + 1), true];
            }
        }

        return null;
    }

    private function processImportRows(array $dataRows, array $columnMap, int $userId, bool $trackerMode, array $headerRow, ?int $sheetConfigId = null, ?string $sheetNameVal = null): array
    {
        $user = User::find($userId);
        $businessId = $user?->business_id ?? 1;
        $syncService = ($sheetConfigId && $sheetNameVal) ? app(RecruitmentGoogleSheetSyncService::class) : null;
        $createdForPush = [];

        $jobOpenings = JobOpening::pluck('id', 'title')->mapWithKeys(fn ($id, $title) => [
            $this->normalizeHeader($title) => $id,
        ]);
        $stages = RecruitmentStage::pluck('id', 'name')->mapWithKeys(fn ($id, $name) => [
            $this->normalizeHeader($name) => $id,
        ]);
        $offeredStageId = $stages[$this->normalizeHeader('Offered')] ?? null;
        $hiredStageId = $stages[$this->normalizeHeader('Hired')] ?? null;
        $defaultStage = RecruitmentStage::where('name', 'Applied')->first()
            ?? RecruitmentStage::orderBy('order')->first();

        $imported = 0;
        $skipped = 0;
        $errors = [];
        $jobsCreated = 0;

        DB::beginTransaction();

        try {
            foreach ($dataRows as $index => $row) {
                $rowNo = $index + ($trackerMode ? 4 : 2);
                $record = $this->mapRowToRecord($row, $columnMap);

                if ($this->isRowEmpty($record)) {
                    continue;
                }

                $jobTitle = trim((string) ($record['job_opening'] ?? ''));
                $email = trim((string) ($record['email'] ?? ''));
                $mobile = $this->normalizeMobile($record['mobile'] ?? '');

                if ($jobTitle === '') {
                    if ($trackerMode) {
                        continue;
                    }
                    $errors[] = "Row {$rowNo}: Job Opening is required.";
                    continue;
                }

                if ($mobile === '') {
                    if ($trackerMode) {
                        continue;
                    }
                    $errors[] = "Row {$rowNo}: Mobile is required.";
                    continue;
                }

                $jobKey = $this->normalizeHeader($jobTitle);
                $jobOpeningId = $jobOpenings[$jobKey] ?? null;

                if (! $jobOpeningId && $trackerMode) {
                    $departmentName = trim((string) ($record['department'] ?? ''));
                    $jobOpeningId = $this->ensureJobOpening(
                        $jobTitle,
                        $departmentName,
                        $userId,
                        $businessId,
                        $jobOpenings,
                        $jobsCreated
                    );
                }

                if (! $jobOpeningId) {
                    $errors[] = "Row {$rowNo}: Job Opening \"{$jobTitle}\" not found. Create the job first or use exact title.";
                    continue;
                }

                [$firstName, $lastName] = $this->resolveName($record);
                if ($firstName === '' && $trackerMode) {
                    $firstName = 'Candidate';
                    $lastName = substr(preg_replace('/\D/', '', $mobile), -4) ?: (string) $rowNo;
                }

                if ($firstName === '') {
                    $errors[] = "Row {$rowNo}: Candidate name is required.";
                    continue;
                }

                if ($email === '') {
                    if ($trackerMode) {
                        $email = $this->generateImportEmail($mobile, $rowNo);
                    } else {
                        $errors[] = "Row {$rowNo}: Email is required.";
                        continue;
                    }
                }

                if ($this->candidateExists($email, $mobile, $jobOpeningId)) {
                    $skipped++;
                    continue;
                }

                $stageName = $this->mapTrackerStatus(trim((string) ($record['stage'] ?? '')));
                $stageId = $stageName !== ''
                    ? ($stages[$this->normalizeHeader($stageName)] ?? ($defaultStage?->id))
                    : ($defaultStage?->id);

                $appliedDate = $this->parseDate($record['applied_date'] ?? null);
                $offerDate = $this->parseDate($record['offer_date'] ?? null);
                $joiningDate = $this->parseDate($record['joining_date'] ?? null);

                $coverLetter = $this->buildCoverLetter($record);

                $candidate = Candidate::create([
                    'job_opening_id' => $jobOpeningId,
                    'sheet_config_id' => $sheetConfigId,
                    'sheet_name' => $sheetNameVal,
                    'sheet_department' => $this->nullableString($record['department'] ?? null) ?: $sheetNameVal,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $email,
                    'mobile' => $mobile,
                    'current_location' => $this->nullableString($record['current_location'] ?? null),
                    'total_experience' => $this->nullableString($record['total_experience'] ?? null),
                    'current_company' => $this->nullableString($record['current_company'] ?? null),
                    'current_salary' => $this->nullableString($record['current_salary'] ?? null),
                    'expected_salary' => $this->nullableString($record['expected_salary'] ?? null),
                    'notice_period' => $this->nullableString($record['notice_period'] ?? null),
                    'skills' => $this->nullableString($record['skills'] ?? null),
                    'linkedin_url' => $this->nullableUrl($record['linkedin_url'] ?? null),
                    'portfolio_url' => $this->nullableUrl($record['portfolio_url'] ?? null),
                    'cover_letter' => $coverLetter !== '' ? $coverLetter : null,
                    'current_stage_id' => $stageId,
                    'status' => 'Active',
                    'applied_date' => $appliedDate ?? now(),
                    'offer_date' => $offerDate,
                    'joining_date' => $joiningDate,
                ]);

                $this->syncImportStageHistories(
                    $candidate,
                    $stageId,
                    $offerDate,
                    $joiningDate,
                    $offeredStageId,
                    $hiredStageId,
                    $userId,
                    $trackerMode
                );

                $candidate->activityLogs()->create([
                    'action' => 'Candidate Imported',
                    'description' => $trackerMode
                        ? 'Candidate imported from Akalp Recruitment Tracker.'
                        : 'Candidate imported from Excel file.',
                    'user_id' => $userId,
                ]);

                if ($syncService) {
                    $createdForPush[] = $candidate;
                }

                $imported++;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        if ($syncService && ! empty($createdForPush)) {
            foreach ($createdForPush as $cPush) {
                $syncService->pushCandidateUpsert($cPush);
            }
        }

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'errors' => $errors,
            'jobs_created' => $jobsCreated,
            'tracker_mode' => $trackerMode,
            'header' => $headerRow,
        ];
    }

    private function syncImportStageHistories(
        Candidate $candidate,
        ?int $currentStageId,
        ?Carbon $offerDate,
        ?Carbon $joiningDate,
        ?int $offeredStageId,
        ?int $hiredStageId,
        int $userId,
        bool $trackerMode
    ): void {
        $notes = $trackerMode ? 'Imported from Recruitment Tracker.' : 'Imported from Excel.';

        if ($offerDate && $offeredStageId) {
            $this->createStageHistory($candidate, null, $offeredStageId, $offerDate, $notes, $userId);
        }

        if ($joiningDate && $hiredStageId) {
            $fromStage = $offerDate && $offeredStageId ? $offeredStageId : null;
            $this->createStageHistory($candidate, $fromStage, $hiredStageId, $joiningDate, $notes, $userId);
        }

        if ($offerDate || $joiningDate) {
            return;
        }

        if ($currentStageId) {
            $this->createStageHistory($candidate, null, $currentStageId, now(), $notes, $userId);
        }
    }

    private function createStageHistory(
        Candidate $candidate,
        ?int $fromStageId,
        int $toStageId,
        Carbon $when,
        string $notes,
        int $userId
    ): void {
        $exists = $candidate->stageHistories()
            ->where('to_stage_id', $toStageId)
            ->whereDate('created_at', $when->toDateString())
            ->exists();

        if ($exists) {
            return;
        }

        $candidate->stageHistories()->create([
            'from_stage_id' => $fromStageId,
            'to_stage_id' => $toStageId,
            'notes' => $notes,
            'moved_by' => $userId,
            'created_at' => $when,
            'updated_at' => $when,
        ]);
    }

    private function ensureJobOpening(
        string $title,
        string $departmentName,
        int $userId,
        int $businessId,
        &$jobOpenings,
        int &$jobsCreated
    ): int {
        $key = $this->normalizeHeader($title);
        if (isset($jobOpenings[$key])) {
            return $jobOpenings[$key];
        }

        $departmentId = $this->resolveDepartmentId($departmentName, $businessId, $userId);

        $job = JobOpening::create([
            'title' => $title,
            'department_id' => $departmentId,
            'no_of_positions' => 1,
            'job_type' => 'Full-time',
            'status' => 'Open',
            'created_by' => $userId,
            'description' => 'Auto-created during tracker import.',
        ]);

        $jobOpenings[$key] = $job->id;
        $jobsCreated++;

        return $job->id;
    }

    private function resolveDepartmentId(string $departmentName, int $businessId, int $userId): int
    {
        if ($departmentName !== '') {
            $existing = Category::where('business_id', $businessId)
                ->where('category_type', 'hrm_department')
                ->whereRaw('LOWER(name) = ?', [strtolower($departmentName)])
                ->first();

            if ($existing) {
                return $existing->id;
            }

            $created = Category::create([
                'business_id' => $businessId,
                'name' => $departmentName,
                'category_type' => 'hrm_department',
                'short_code' => Str::slug($departmentName) ?: 'dept',
                'parent_id' => 0,
                'created_by' => $userId,
            ]);

            return $created->id;
        }

        $fallback = Category::where('business_id', $businessId)
            ->where('category_type', 'hrm_department')
            ->first();

        if ($fallback) {
            return $fallback->id;
        }

        $created = Category::create([
            'business_id' => $businessId,
            'name' => 'General',
            'category_type' => 'hrm_department',
            'short_code' => 'general',
            'parent_id' => 0,
            'created_by' => $userId,
        ]);

        return $created->id;
    }

    private function candidateExists(string $email, string $mobile, int $jobOpeningId): bool
    {
        return Candidate::where('job_opening_id', $jobOpeningId)
            ->where(function ($query) use ($email, $mobile) {
                $query->where('email', $email);
                if ($mobile !== '') {
                    $query->orWhere('mobile', $mobile);
                }
            })
            ->exists();
    }

    private function mapTrackerStatus(string $status): string
    {
        $normalized = $this->normalizeHeader($status);

        return self::TRACKER_STATUS_MAP[$normalized] ?? $status;
    }

    private function generateImportEmail(string $mobile, int $rowNo): string
    {
        $digits = preg_replace('/\D/', '', $mobile) ?: (string) $rowNo;

        return 'import_' . $digits . '@recruitment.local';
    }

    private function normalizeMobile($value): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }

        if (preg_match('/(\d{10,15})/', preg_replace('/[^\d,+]/', ' ', $value), $matches)) {
            return $matches[1];
        }

        return preg_replace('/\s+/', ' ', $value);
    }

    private function buildCoverLetter(array $record): string
    {
        $parts = [];

        $coverLetter = trim((string) ($record['cover_letter'] ?? ''));
        if ($coverLetter !== '') {
            $parts[] = $coverLetter;
        }

        $qualification = trim((string) ($record['qualification'] ?? ''));
        if ($qualification !== '') {
            $parts[] = 'Qualification: ' . $qualification;
        }

        return implode("\n", $parts);
    }

    private function normalizeHeader($value): string
    {
        $text = strtolower(trim(preg_replace('/\s+/', ' ', (string) $value)));

        return $text;
    }

    private function resolveColumnMap(array $headerRow): array
    {
        $map = [];
        $matched = 0;

        foreach ($headerRow as $index => $header) {
            if ($header === '') {
                continue;
            }
            foreach (self::COLUMN_ALIASES as $field => $aliases) {
                if (in_array($header, $aliases, true) || $header === $field) {
                    $map[$field] = $index;
                    $matched++;
                    break;
                }
            }
        }

        if ($matched >= 3) {
            return $map;
        }

        $fixed = [];
        foreach (self::FIXED_COLUMNS as $i => $field) {
            $fixed[$field] = $i;
        }

        return $fixed;
    }

    private function mapRowToRecord(array $row, array $columnMap): array
    {
        $record = [];
        foreach ($columnMap as $field => $index) {
            $record[$field] = isset($row[$index]) ? trim((string) $row[$index]) : '';
        }

        return $record;
    }

    private function isRowEmpty(array $record): bool
    {
        foreach ($record as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }

    private function resolveName(array $record): array
    {
        $first = trim((string) ($record['first_name'] ?? ''));
        $last = trim((string) ($record['last_name'] ?? ''));

        if ($first !== '') {
            if ($last === '' && str_contains($first, ' ')) {
                $parts = preg_split('/\s+/', $first);
                $last = array_pop($parts);
                $first = implode(' ', $parts);
            }

            return [$first, $last];
        }

        $full = trim((string) ($record['full_name'] ?? ''));
        if ($full === '') {
            return ['', ''];
        }

        $parts = preg_split('/\s+/', $full);
        if (count($parts) === 1) {
            return [$parts[0], ''];
        }

        $last = array_pop($parts);

        return [implode(' ', $parts), $last];
    }

    private function parseDate($value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            $serial = (float) $value;
            if ($serial > 40000 && $serial < 60000) {
                return Carbon::createFromTimestampUTC((int) (($serial - 25569) * 86400))->startOfDay();
            }
        }

        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        $formats = ['d/m/Y', 'd-m-Y', 'Y-m-d', 'm/d/Y', 'd/m/y', 'd-M-Y', 'd-M-y'];
        foreach ($formats as $format) {
            try {
                return Carbon::createFromFormat($format, $value)->startOfDay();
            } catch (\Throwable $e) {
            }
        }

        try {
            return Carbon::parse($value)->startOfDay();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function nullableString($value): ?string
    {
        $value = trim((string) $value);

        return $value !== '' ? $value : null;
    }

    private function nullableUrl($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if (! preg_match('#^https?://#i', $value)) {
            $value = 'https://' . ltrim($value, '/');
        }

        return filter_var($value, FILTER_VALIDATE_URL) ? $value : null;
    }
}
