<?php

namespace App\Services;

use App\Category;
use App\Models\Candidate;
use App\Models\JobOpening;
use App\Models\RecruitmentStage;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class RecruitmentGoogleSheetSyncService
{
    public const DEFAULT_SPREADSHEET_ID = '1EfbHaj1FW6qCxXTWPN8yAfbPphlpQ4ZL0mKJP-V5uSk';
    public const DEFAULT_SHEET_NAME = 'Akalp-Recruitment Tracker';

    /**
     * Formula / lookup tabs in the spreadsheet that should NOT be imported as candidate rows.
     */
    private const IGNORED_TABS = [
        'dashboard(akalp)',
        'dashboard',
        'akalpmonthly summary',
        'monthly summary',
        'lists',
        'summary',
        'instructions',
    ];

    /**
     * Normalized header aliases across all department sheets.
     */
    private const HEADER_ALIASES = [
        'sno' => ['s.no', 'sno', 's no', 'sr no', 'sr.no', 'serial no'],
        'manager' => ['manager', 'hiring mgr.', 'hiring mgr', 'hiring manager', 'reporting manager'],
        'recruiter' => ['recruiter', 'hr', 'assigned hr'],
        'department' => ['department', 'dept.', 'dept', 'division'],
        'job_opening' => ['job opening', 'job title', 'position', 'designation', 'role', 'post', 'vacancy', 'job applied'],
        'open_date' => ['open date', 'opening date'],
        'calling_date' => ['calling date', 'applied date', 'application date', 'date applied', 'apply date', 'date'],
        'source' => ['source', 'channel', 'portal'],
        'full_name' => ['candidate name', 'name', 'applicant name', 'full name'],
        'first_name' => ['first name', 'firstname', 'fname'],
        'last_name' => ['last name', 'lastname', 'lname', 'surname'],
        'email' => ['email', 'email id', 'e-mail', 'mail id', 'mail'],
        'mobile' => ['contact no.', 'contact no', 'contact', 'mobile', 'mobile no', 'phone', 'phone number', 'contact number', 'whatsapp'],
        'shortlisted' => ['shortlisted', 'open', 'stage', 'current stage', 'recruitment stage', 'status', 'candidate stage'],
        'location' => ['native /current location', 'native/current location', 'current location', 'location', 'city', 'address'],
        'remarks' => ['remarks', 'remark', 'cover letter / remarks', 'cover letter', 'notes', 'description'],
        'current_salary' => ['current salary', 'in hand salary', 'in-hand salary', 'inhand salary', 'ctc', 'current ctc', 'present salary'],
        'expected_salary' => ['expected salary', 'expected ctc', 'salary expected'],
        'cv_url' => ['cv', 'resume', 'resume link', 'cv link', 'portfolio url', 'portfolio'],
        'linkedin_url' => ['linkedin url', 'linkedin', 'linkedin profile'],
        'interview_date' => ['interview date', 'interview date/time', 'interview'],
        'joined' => ['joined', 'hired'],
        'offer_date' => ['offer date', 'offered date'],
        'joining_date' => ['joining date', 'join date', 'date of joining'],
        'experience' => ['exp', 'experience', 'total experience', 'years of experience'],
        'current_company' => ['current company', 'company', 'organization', 'organisation', 'employer'],
        'notice_period' => ['notice period', 'notice', 'np'],
        'skills' => ['skills', 'skill set', 'technical skills', 'key skills'],
        'communication' => ['communication', 'comm'],
        'comment' => ['comment', 'comments'],
    ];

    /**
     * Get all configured Google Drive recruitment trackers.
     */
    public function getAllConfigs()
    {
        $configs = DB::table('recruitment_sheet_configs')->orderBy('id')->get();
        if ($configs->isEmpty()) {
            $this->getConfig();
            $configs = DB::table('recruitment_sheet_configs')->orderBy('id')->get();
        }
        foreach ($configs as $cfg) {
            $cfg->short_label = $this->shortTrackerLabel((string) $cfg->spreadsheet_name);
        }
        return $configs;
    }

    /**
     * Short display label for a tracker workbook.
     */
    public function shortTrackerLabel(string $name): string
    {
        $low = strtolower($name);
        if (str_contains($low, 'jital')) return 'Jital Solution';
        if (str_contains($low, 'coaching')) return 'Coaching Project';
        if (str_contains($low, 'akalp')) return 'Akalp';
        return trim(str_replace('_', ' ', $name)) ?: 'Tracker';
    }

    /**
     * Get or initialize a recruitment sheet sync config record.
     */
    public function getConfig(?int $configId = null)
    {
        $config = $configId
            ? DB::table('recruitment_sheet_configs')->where('id', $configId)->first()
            : DB::table('recruitment_sheet_configs')->orderBy('id')->first();

        if (! $config && ! $configId) {
            $id = DB::table('recruitment_sheet_configs')->insertGetId([
                'spreadsheet_id' => self::DEFAULT_SPREADSHEET_ID,
                'spreadsheet_name' => 'Akalp_Recruitment_Tracker_',
                'spreadsheet_url' => 'https://docs.google.com/spreadsheets/d/' . self::DEFAULT_SPREADSHEET_ID . '/edit?usp=drivesdk',
                'sync_secret' => 'akalp_recruit_' . substr(md5(self::DEFAULT_SPREADSHEET_ID), 0, 16),
                'auto_sync_enabled' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $config = DB::table('recruitment_sheet_configs')->where('id', $id)->first();
        }

        if ($config) {
            $config->short_label = $this->shortTrackerLabel((string) $config->spreadsheet_name);
        }

        return $config;
    }

    /**
     * Save updated Web App URL / spreadsheet settings for a specific tracker.
     */
    public function saveConfig(array $data, ?int $configId = null)
    {
        $config = $this->getConfig($configId);
        if (! $config) {
            return null;
        }
        $update = [
            'updated_at' => now(),
        ];

        if (array_key_exists('spreadsheet_id', $data) && trim((string) $data['spreadsheet_id']) !== '') {
            $update['spreadsheet_id'] = trim((string) $data['spreadsheet_id']);
        }
        if (array_key_exists('spreadsheet_url', $data) && trim((string) $data['spreadsheet_url']) !== '') {
            $update['spreadsheet_url'] = trim((string) $data['spreadsheet_url']);
        }
        if (array_key_exists('webapp_url', $data)) {
            $update['webapp_url'] = trim((string) $data['webapp_url']) ?: null;
        }
        if (array_key_exists('sync_secret', $data) && trim((string) $data['sync_secret']) !== '') {
            $update['sync_secret'] = trim((string) $data['sync_secret']);
        }
        if (array_key_exists('auto_sync_enabled', $data)) {
            $update['auto_sync_enabled'] = (bool) $data['auto_sync_enabled'];
        }

        DB::table('recruitment_sheet_configs')->where('id', $config->id)->update($update);

        return $this->getConfig((int) $config->id);
    }

    /**
     * Return list of synced sheet tabs grouped with tracker info & candidate counts.
     */
    public function getSheetTabsWithCounts(): array
    {
        $configsById = $this->getAllConfigs()->keyBy('id');

        $rows = Candidate::select('sheet_config_id', 'sheet_name', DB::raw('COUNT(*) as total'))
            ->whereNotNull('sheet_name')
            ->where('sheet_name', '!=', '')
            ->groupBy('sheet_config_id', 'sheet_name')
            ->orderBy('sheet_config_id')
            ->orderByDesc('total')
            ->get();

        $tabs = [];
        foreach ($rows as $row) {
            $cfgId = (int) ($row->sheet_config_id ?: 1);
            $cfg = $configsById->get($cfgId);
            $trackerLabel = $cfg ? $cfg->short_label : 'Akalp';
            $displayTab = $row->sheet_name;
            if (strtolower($displayTab) === 'sheet5' && $trackerLabel === 'Coaching Project') {
                $displayTab = 'Coaching Tracker (Sheet5)';
            }

            $tabs[] = [
                'config_id' => $cfgId,
                'tracker_label' => $trackerLabel,
                'name' => $row->sheet_name,
                'display_name' => $displayTab,
                'count' => (int) $row->total,
            ];
        }

        return $tabs;
    }

    /**
     * Check if a sheet tab name should be ignored (dashboard / formula / lookup tab).
     */
    public function isIgnoredTab(string $tabName): bool
    {
        $norm = strtolower(trim($tabName));
        if ($norm === '') {
            return true;
        }
        foreach (self::IGNORED_TABS as $ignored) {
            if ($norm === $ignored || str_contains($norm, 'dashboard') || str_contains($norm, 'monthly summary')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Pull ALL department sheets live from a specific tracker's deployed Google Apps Script Web App.
     */
    public function syncFromWebApp(?int $configId = null, bool $pruneMissing = true): array
    {
        $config = $this->getConfig($configId);
        if (! $config || empty($config->webapp_url)) {
            return [
                'success' => false,
                'message' => 'Google Apps Script Web App URL is not configured for ' . ($config->short_label ?? 'this tracker') . ' yet.',
            ];
        }

        try {
            $response = Http::timeout(60)
                ->withOptions(['allow_redirects' => true])
                ->get($config->webapp_url, [
                    'action' => 'pull_all',
                    'secret' => $config->sync_secret,
                ]);

            if (! $response->successful()) {
                $err = 'Google Sheet Web App returned HTTP ' . $response->status();
                $this->recordSyncError((int) $config->id, $err);
                return ['success' => false, 'message' => $err];
            }

            $payload = $response->json();
            if (! is_array($payload) || empty($payload['success']) || ! isset($payload['sheets']) || ! is_array($payload['sheets'])) {
                $bodyStr = (string) $response->body();
                if (stripos($bodyStr, 'accounts.google.com') !== false || stripos($bodyStr, 'Sign in - Google Accounts') !== false || stripos($config->webapp_url, '/a/macros/') !== false) {
                    $err = 'Google Apps Script requires login ("Who has access" is restricted). In Apps Script, go to Deploy → Manage deployments → Edit → change "Who has access" to "Anyone", deploy, and paste the new https://script.google.com/macros/s/.../exec URL.';
                } else {
                    $err = is_array($payload) && ! empty($payload['message'])
                        ? (string) $payload['message']
                        : 'Invalid JSON response from Google Sheet Web App.';
                }
                $this->recordSyncError((int) $config->id, $err);
                return ['success' => false, 'message' => $err];
            }

            // Guard against accidentally pasting the wrong spreadsheet's Web App URL
            if (! empty($payload['spreadsheet_id']) && ! empty($config->spreadsheet_id) && $payload['spreadsheet_id'] !== $config->spreadsheet_id) {
                $actualName = $payload['spreadsheet_name'] ?? $payload['spreadsheet_id'];
                $err = "Mismatch blocked: this Web App URL belongs to \"{$actualName}\", not \"{$config->spreadsheet_name}\". Please paste the correct Web App URL for {$config->short_label}.";
                $this->recordSyncError((int) $config->id, $err);
                return ['success' => false, 'message' => $err];
            }

            $result = $this->syncSheetsPayload($payload['sheets'], (int) $config->id, $pruneMissing);
            $summaryText = sprintf(
                'Synced %d sheet(s): %d added, %d updated, %d removed.',
                $result['sheets_synced'],
                $result['created'],
                $result['updated'],
                $result['deleted']
            );

            DB::table('recruitment_sheet_configs')->where('id', $config->id)->update([
                'last_synced_at' => now(),
                'last_sync_summary' => $summaryText,
                'last_sync_error' => null,
                'updated_at' => now(),
            ]);

            $result['success'] = true;
            $result['message'] = "[{$config->short_label}] {$summaryText}";
            return $result;
        } catch (\Throwable $e) {
            Log::error('Recruitment Google Sheet pull failed: ' . $e->getMessage());
            $this->recordSyncError((int) $config->id, $e->getMessage());
            return [
                'success' => false,
                'message' => 'Sync failed: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Pull all connected trackers (used by scheduler & "Sync All").
     */
    public function syncAllConnectedWebApps(bool $pruneMissing = true): array
    {
        $results = [];
        foreach ($this->getAllConfigs() as $cfg) {
            if (! empty($cfg->webapp_url) && ! empty($cfg->auto_sync_enabled)) {
                $results[$cfg->id] = $this->syncFromWebApp((int) $cfg->id, $pruneMissing);
            }
        }
        return $results;
    }

    /**
     * Sync all candidate sheets from a local exported .xlsx file for a specific tracker config.
     */
    public function syncFromXlsx(string $xlsxPath, ?int $configId = null, bool $pruneMissing = false): array
    {
        if (! file_exists($xlsxPath)) {
            return ['success' => false, 'message' => 'Spreadsheet file not found: ' . $xlsxPath];
        }

        $config = $this->getConfig($configId);
        $resolvedConfigId = (int) $config->id;

        $reader = IOFactory::createReader('Xlsx');
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($xlsxPath);

        $sheetsPayload = [];
        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $title = trim((string) $sheet->getTitle());
            if ($this->isIgnoredTab($title)) {
                continue;
            }

            $rawRows = $sheet->toArray(null, false, false, false);
            if (empty($rawRows)) {
                continue;
            }

            $headerIdx = $this->findHeaderRowIndex($rawRows);
            if ($headerIdx === null) {
                // Skip KPI Dashboard / Monthly Summary / Lookup tabs that have no candidate name header
                continue;
            }

            $headers = $rawRows[$headerIdx] ?? [];
            $rows = [];
            $totalRows = count($rawRows);
            for ($r = $headerIdx + 1; $r < $totalRows; $r++) {
                $rowVals = $rawRows[$r];
                if (! is_array($rowVals)) {
                    continue;
                }
                $hasAny = false;
                foreach ($rowVals as $cell) {
                    if ($cell !== null && trim((string) $cell) !== '') {
                        $hasAny = true;
                        break;
                    }
                }
                if (! $hasAny) {
                    continue;
                }
                $rows[] = [
                    'row_number' => $r + 1, // 1-based Google Sheet row number
                    'values' => $rowVals,
                ];
            }

            $sheetsPayload[] = [
                'sheet_name' => $title,
                'headers' => $headers,
                'rows' => $rows,
            ];
        }

        $result = $this->syncSheetsPayload($sheetsPayload, $resolvedConfigId, $pruneMissing);
        $summaryText = sprintf(
            'Synced %d sheet(s): %d added, %d updated, %d removed.',
            $result['sheets_synced'],
            $result['created'],
            $result['updated'],
            $result['deleted']
        );

        DB::table('recruitment_sheet_configs')->where('id', $resolvedConfigId)->update([
            'last_synced_at' => now(),
            'last_sync_summary' => $summaryText,
            'last_sync_error' => null,
            'updated_at' => now(),
        ]);

        $result['success'] = true;
        $result['message'] = "[{$config->short_label}] {$summaryText}";
        return $result;
    }

    /**
     * Find the 0-based header row index (scanning rows 0..4) that contains a candidate name column.
     */
    private function findHeaderRowIndex(array $rawRows): ?int
    {
        $maxScan = min(5, count($rawRows));
        for ($i = 0; $i < $maxScan; $i++) {
            $row = $rawRows[$i] ?? [];
            if (! is_array($row)) continue;
            $map = $this->mapHeaders($row);
            if (isset($map['full_name']) || isset($map['first_name'])) {
                return $i;
            }
        }
        return null;
    }

    /**
     * Core sheet-by-sheet sync engine. Keeps every workbook & sheet tab isolated with zero overlap.
     */
    public function syncSheetsPayload(array $sheetsPayload, int $configId = 1, bool $pruneMissing = false): array
    {
        $config = $this->getConfig($configId);
        $trackerLabel = $config ? $config->short_label : 'Akalp';
        $stagesByName = RecruitmentStage::all()->keyBy(fn ($s) => strtolower(trim($s->name)));
        $defaultStageId = optional($stagesByName->get('applied'))->id
            ?? optional(RecruitmentStage::orderBy('order')->first())->id;

        $jobOpeningsCache = [];
        foreach (JobOpening::all() as $jo) {
            $jobOpeningsCache[strtolower(trim($jo->title))] = $jo->id;
        }

        $departmentsCache = [];
        foreach (Category::where('category_type', 'hrm_department')->get() as $cat) {
            $departmentsCache[strtolower(trim($cat->name))] = $cat->id;
        }

        // Index existing candidates strictly scoped to this workbook config
        $existingBySyncKey = [];
        $existingBySheetRow = [];
        $legacyUnassigned = [];

        foreach (Candidate::select('id', 'sheet_config_id', 'sheet_name', 'sheet_row_number', 'sheet_sync_key', 'first_name', 'last_name', 'mobile', 'email')->cursor() as $c) {
            if (! empty($c->sheet_sync_key)) {
                $existingBySyncKey[$c->sheet_sync_key] = $c->id;
            }
            if ((int) $c->sheet_config_id === $configId && ! empty($c->sheet_name) && ! empty($c->sheet_row_number)) {
                $existingBySheetRow[strtolower($c->sheet_name) . '#' . $c->sheet_row_number] = $c->id;
            }
            if (empty($c->sheet_name) && $configId === 1) {
                $fullNorm = $this->normalizeName(trim($c->first_name . ' ' . $c->last_name));
                $mobNorm = $this->normalizeMobile((string) $c->mobile);
                if ($fullNorm !== '' && $mobNorm !== '') {
                    $legacyUnassigned[$fullNorm . '|' . $mobNorm] = $c->id;
                }
            }
        }

        $created = 0;
        $updated = 0;
        $deleted = 0;
        $sheetsSynced = 0;
        $perSheetStats = [];

        foreach ($sheetsPayload as $sheetData) {
            $sheetName = trim((string) ($sheetData['sheet_name'] ?? ''));
            if ($this->isIgnoredTab($sheetName)) {
                continue;
            }

            $headers = $sheetData['headers'] ?? [];
            $colMap = $this->mapHeaders($headers);
            if (! isset($colMap['full_name']) && ! isset($colMap['first_name'])) {
                continue;
            }

            $rows = $sheetData['rows'] ?? [];
            $seenIdsInSheet = [];
            $sheetCreated = 0;
            $sheetUpdated = 0;
            $lastKnownJobTitle = null;

            foreach ($rows as $rowObj) {
                $rowNumber = (int) ($rowObj['row_number'] ?? 0);
                $values = $rowObj['values'] ?? [];
                if ($rowNumber < 2 || ! is_array($values)) {
                    continue;
                }

                $parsed = $this->parseSheetRow($sheetName, $rowNumber, $values, $colMap, $lastKnownJobTitle);
                if (! $parsed) {
                    continue;
                }
                if (! empty($parsed['job_title'])) {
                    $lastKnownJobTitle = $parsed['job_title'];
                }

                // Resolve or create JobOpening
                $jobTitle = $parsed['job_title'] ?: ($trackerLabel . ' Opening');
                $deptForOpening = $parsed['department'] ?: $trackerLabel;
                $jobOpeningId = $this->resolveJobOpeningId(
                    $jobTitle,
                    $deptForOpening,
                    $jobOpeningsCache,
                    $departmentsCache
                );

                // Resolve Stage
                $stageId = $this->resolveStageId($parsed['stage_raw'], $parsed['joined_raw'], $parsed['interview_date_raw'], $stagesByName, $defaultStageId);
                $statusVal = $this->resolveStatusFromStageId($stageId, $stagesByName);

                $syncKey = sha1('cfg:' . $configId . '|' . strtolower($sheetName) . '|row:' . $rowNumber);
                $legacySyncKey = $configId === 1 ? sha1(strtolower($sheetName) . '|row:' . $rowNumber) : null;
                $sheetRowKey = strtolower($sheetName) . '#' . $rowNumber;
                $legacyKey = $this->normalizeName($parsed['first_name'] . ' ' . $parsed['last_name']) . '|' . $this->normalizeMobile($parsed['mobile']);

                $candidateId = $existingBySyncKey[$syncKey]
                    ?? ($legacySyncKey ? ($existingBySyncKey[$legacySyncKey] ?? null) : null)
                    ?? $existingBySheetRow[$sheetRowKey]
                    ?? null;

                if (! $candidateId && isset($legacyUnassigned[$legacyKey])) {
                    $candidateId = $legacyUnassigned[$legacyKey];
                    unset($legacyUnassigned[$legacyKey]);
                }

                $payload = [
                    'job_opening_id' => $jobOpeningId,
                    'sheet_config_id' => $configId,
                    'sheet_name' => $sheetName,
                    'sheet_row_number' => $rowNumber,
                    'sheet_department' => $parsed['department'] ?: $trackerLabel,
                    'sheet_sync_key' => $syncKey,
                    'sheet_extra_data' => $parsed['extra'],
                    'last_synced_at' => now(),
                    'first_name' => mb_substr($parsed['first_name'], 0, 250),
                    'last_name' => mb_substr($parsed['last_name'], 0, 250),
                    'email' => mb_substr($parsed['email'], 0, 250),
                    'mobile' => mb_substr($parsed['mobile'], 0, 50),
                    'current_location' => $parsed['location'] ? mb_substr($parsed['location'], 0, 250) : null,
                    'total_experience' => $parsed['experience'] ? mb_substr($parsed['experience'], 0, 100) : null,
                    'current_company' => $parsed['current_company'] ? mb_substr($parsed['current_company'], 0, 250) : null,
                    'current_salary' => $parsed['current_salary'] ? mb_substr($parsed['current_salary'], 0, 100) : null,
                    'expected_salary' => $parsed['expected_salary'] ? mb_substr($parsed['expected_salary'], 0, 100) : null,
                    'notice_period' => $parsed['notice_period'] ? mb_substr($parsed['notice_period'], 0, 100) : null,
                    'skills' => $parsed['skills'] ?: null,
                    'linkedin_url' => $parsed['linkedin_url'] ? mb_substr($parsed['linkedin_url'], 0, 250) : null,
                    'portfolio_url' => $parsed['cv_url'] ? mb_substr($parsed['cv_url'], 0, 250) : null,
                    'cover_letter' => $parsed['remarks'] ?: null,
                    'current_stage_id' => $stageId,
                    'status' => $statusVal,
                    'applied_date' => $parsed['applied_date'] ?: now(),
                    'offer_date' => $parsed['offer_date'],
                    'joining_date' => $parsed['joining_date'],
                ];

                if ($candidateId) {
                    Candidate::where('id', $candidateId)->update($payload);
                    $seenIdsInSheet[$candidateId] = true;
                    $updated++;
                    $sheetUpdated++;
                } else {
                    $newCand = Candidate::create($payload);
                    $existingBySyncKey[$syncKey] = $newCand->id;
                    $existingBySheetRow[$sheetRowKey] = $newCand->id;
                    $seenIdsInSheet[$newCand->id] = true;
                    $created++;
                    $sheetCreated++;
                }
            }

            // Prune candidates removed from this workbook+sheet tab on Google Drive
            $sheetDeleted = 0;
            if ($pruneMissing && ! empty($seenIdsInSheet)) {
                $toDelete = Candidate::where('sheet_config_id', $configId)
                    ->where('sheet_name', $sheetName)
                    ->whereNotIn('id', array_keys($seenIdsInSheet))
                    ->pluck('id')
                    ->toArray();

                if (! empty($toDelete)) {
                    Candidate::whereIn('id', $toDelete)->delete();
                    $sheetDeleted = count($toDelete);
                    $deleted += $sheetDeleted;
                }
            }

            $sheetsSynced++;
            $perSheetStats[$sheetName] = [
                'created' => $sheetCreated,
                'updated' => $sheetUpdated,
                'deleted' => $sheetDeleted,
                'total_in_sheet' => count($seenIdsInSheet),
            ];
        }

        return [
            'sheets_synced' => $sheetsSynced,
            'created' => $created,
            'updated' => $updated,
            'deleted' => $deleted,
            'per_sheet' => $perSheetStats,
        ];
    }

    /**
     * Push a newly created or updated candidate from Laravel → its exact Google Sheet workbook, tab & row.
     */
    public function pushCandidateUpsert(Candidate $candidate): array
    {
        $config = $this->getConfig($candidate->sheet_config_id ? (int) $candidate->sheet_config_id : null);
        if (! $config || empty($config->webapp_url) || empty($config->auto_sync_enabled)) {
            return ['pushed' => false, 'reason' => 'Web App URL not configured or auto-sync disabled.'];
        }

        try {
            $candidate->loadMissing(['jobOpening', 'currentStage']);
            $sheetName = trim((string) ($candidate->sheet_name ?: self::DEFAULT_SHEET_NAME));
            $extra = is_array($candidate->sheet_extra_data) ? $candidate->sheet_extra_data : [];

            $rawStage = optional($candidate->currentStage)->name ?: 'Applied';
            $sheetStage = $this->mapPortalStageToSheetStatus($rawStage, $sheetName);

            $payload = [
                'action' => 'upsert',
                'secret' => $config->sync_secret,
                'sheet_name' => $sheetName,
                'row_number' => $candidate->sheet_row_number ? (int) $candidate->sheet_row_number : null,
                'record' => [
                    'candidate_id' => $candidate->id,
                    'first_name' => $candidate->first_name,
                    'last_name' => $candidate->last_name === '-' ? '' : $candidate->last_name,
                    'full_name' => trim($candidate->first_name . ' ' . ($candidate->last_name === '-' ? '' : $candidate->last_name)),
                    'email' => str_ends_with((string) $candidate->email, '@recruitment.local') ? '' : $candidate->email,
                    'mobile' => $candidate->mobile,
                    'department' => $candidate->sheet_department ?: $sheetName,
                    'job_opening' => optional($candidate->jobOpening)->title ?: '',
                    'stage' => $sheetStage,
                    'location' => $candidate->current_location ?: '',
                    'experience' => $candidate->total_experience ?: '',
                    'current_company' => $candidate->current_company ?: '',
                    'current_salary' => $candidate->current_salary ?: '',
                    'expected_salary' => $candidate->expected_salary ?: '',
                    'notice_period' => $candidate->notice_period ?: '',
                    'skills' => $candidate->skills ?: '',
                    'linkedin_url' => $candidate->linkedin_url ?: '',
                    'cv_url' => $candidate->portfolio_url ?: '',
                    'remarks' => $candidate->cover_letter ?: '',
                    'applied_date' => $candidate->applied_date ? $candidate->applied_date->format('d-m-Y') : '',
                    'offer_date' => $candidate->offer_date ? $candidate->offer_date->format('d-m-Y') : '',
                    'joining_date' => $candidate->joining_date ? $candidate->joining_date->format('d-m-Y') : '',
                    'manager' => $extra['manager'] ?? '',
                    'recruiter' => $extra['recruiter'] ?? '',
                    'source' => $extra['source'] ?? '',
                    'open_date' => $extra['open_date'] ?? '',
                    'interview_date' => $extra['interview_date'] ?? '',
                    'communication' => $extra['communication'] ?? '',
                    'comment' => $extra['comment'] ?? '',
                    'extra' => $extra,
                ],
            ];

            $response = Http::timeout(20)
                ->withOptions(['allow_redirects' => true])
                ->post($config->webapp_url, $payload);

            $json = $response->json();
            if ($response->successful() && is_array($json) && ! empty($json['success'])) {
                $newRow = ! empty($json['row_number']) ? (int) $json['row_number'] : $candidate->sheet_row_number;
                $candidate->update([
                    'sheet_config_id' => (int) $config->id,
                    'sheet_name' => $sheetName,
                    'sheet_row_number' => $newRow,
                    'sheet_sync_key' => $newRow ? sha1('cfg:' . $config->id . '|' . strtolower($sheetName) . '|row:' . $newRow) : $candidate->sheet_sync_key,
                    'last_synced_at' => now(),
                ]);

                return ['pushed' => true, 'row_number' => $newRow];
            }

            $err = is_array($json) && ! empty($json['message']) ? $json['message'] : ('HTTP ' . $response->status());
            if (! is_array($json)) {
                $cleanBody = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', (string) $response->body());
                $cleanBody = preg_replace('/<style\b[^>]*>.*?<\/style>/is', '', $cleanBody);
                $snippet = trim(preg_replace('/\s+/', ' ', strip_tags($cleanBody)));
                if ($snippet !== '') {
                    $err = mb_substr($snippet, 0, 220);
                }
            }
            Log::warning('Recruitment Google Sheet push upsert failed: ' . $err, ['candidate_id' => $candidate->id]);
            return ['pushed' => false, 'reason' => $err];
        } catch (\Throwable $e) {
            Log::warning('Recruitment Google Sheet push upsert exception: ' . $e->getMessage(), ['candidate_id' => $candidate->id]);
            return ['pushed' => false, 'reason' => $e->getMessage()];
        }
    }

    /**
     * Map Laravel RecruitmentStage names to Google Sheet dropdown-valid status values.
     */
    private function mapPortalStageToSheetStatus(string $stageName, string $sheetName = ''): string
    {
        $low = strtolower(trim($stageName));
        $sheetLow = strtolower(trim($sheetName));

        if ($low === 'applied' || $low === 'submissions' || $low === '') {
            return str_contains($sheetLow, 'political') ? 'Shortlisted' : 'Open';
        }
        if ($low === 'screening') {
            return str_contains($sheetLow, 'jital') ? 'Open' : 'Shortlisted';
        }
        if ($low === 'interview') {
            return 'Interview';
        }
        if ($low === 'offered') {
            return 'Offered';
        }
        if ($low === 'hired' || $low === 'joined') {
            return 'Joined';
        }
        if ($low === 'rejected' || $low === 'archived') {
            return 'Rejected';
        }

        return 'Open';
    }

    /**
     * Push any locally added candidates (sheet_row_number IS NULL) for a tracker up to Google Sheets.
     */
    public function pushPendingLocalCandidates(?int $configId = null): int
    {
        $config = $this->getConfig($configId);
        if (! $config || empty($config->webapp_url) || empty($config->auto_sync_enabled)) {
            return 0;
        }

        $pending = Candidate::where('sheet_config_id', (int) $config->id)
            ->whereNull('sheet_row_number')
            ->orderBy('id')
            ->get();

        $pushedCount = 0;
        foreach ($pending as $cand) {
            $res = $this->pushCandidateUpsert($cand);
            if (! empty($res['pushed'])) {
                $pushedCount++;
            }
        }

        return $pushedCount;
    }

    /**
     * Push candidate deletion from Laravel → its exact Google Sheet workbook, tab & row.
     */
    public function pushCandidateDelete(Candidate $candidate): array
    {
        $config = $this->getConfig($candidate->sheet_config_id ? (int) $candidate->sheet_config_id : null);
        if (! $config || empty($config->webapp_url) || empty($config->auto_sync_enabled)) {
            return ['pushed' => false, 'reason' => 'Web App URL not configured.'];
        }
        if (empty($candidate->sheet_name) || empty($candidate->sheet_row_number)) {
            return ['pushed' => false, 'reason' => 'Candidate is not linked to a Google Sheet row.'];
        }

        try {
            $deletedRow = (int) $candidate->sheet_row_number;
            $sheetName = (string) $candidate->sheet_name;

            $response = Http::timeout(20)
                ->withOptions(['allow_redirects' => true])
                ->post($config->webapp_url, [
                    'action' => 'delete',
                    'secret' => $config->sync_secret,
                    'sheet_name' => $sheetName,
                    'row_number' => $deletedRow,
                    'full_name' => trim($candidate->first_name . ' ' . ($candidate->last_name === '-' ? '' : $candidate->last_name)),
                ]);

            $json = $response->json();
            if ($response->successful() && is_array($json) && ! empty($json['success'])) {
                DB::table('candidates')
                    ->where('sheet_config_id', (int) $config->id)
                    ->where('sheet_name', $sheetName)
                    ->where('sheet_row_number', '>', $deletedRow)
                    ->decrement('sheet_row_number');

                return ['pushed' => true];
            }

            return ['pushed' => false, 'reason' => 'Delete push returned HTTP ' . $response->status()];
        } catch (\Throwable $e) {
            Log::warning('Recruitment Google Sheet delete push exception: ' . $e->getMessage());
            return ['pushed' => false, 'reason' => $e->getMessage()];
        }
    }

    /**
     * Generate ready-to-paste Google Apps Script code for a specific tracker workbook.
     */
    public function getAppsScriptCode(?int $configId = null): string
    {
        $config = $this->getConfig($configId);
        $secret = addslashes((string) ($config->sync_secret ?: 'akalp_recruit_sync'));
        $trackerName = addslashes((string) ($config->spreadsheet_name ?: 'Recruitment Tracker'));

        return <<<JS
/**
 * {$trackerName} — Two-Way Sync Bridge for Laravel Portal
 * Paste into Extensions → Apps Script inside {$trackerName}
 * Deploy → New deployment → Web app → Execute as: Me | Who has access: Anyone
 */
const SYNC_SECRET = '{$secret}';
const IGNORED_TABS = ['dashboard(akalp)', 'dashboard(jital)', 'dashboard', 'akalpmonthly summary', 'jital monthly summary', 'monthly summary', 'lists', 'summary', 'instructions'];

function isIgnoredTab_(name) {
  var n = String(name || '').trim().toLowerCase();
  if (!n) return true;
  return IGNORED_TABS.indexOf(n) !== -1 || n.indexOf('dashboard') !== -1 || n.indexOf('monthly summary') !== -1;
}

function findHeaderRowIndex_(values) {
  var maxScan = Math.min(5, values.length);
  for (var i = 0; i < maxScan; i++) {
    var row = values[i] || [];
    for (var c = 0; c < row.length; c++) {
      var h = String(row[c] || '').trim().toLowerCase();
      if (h === 'candidate name' || h === 'first name' || h === 'name') return i;
    }
  }
  return -1;
}

function doGet(e) {
  try {
    var secret = (e && e.parameter && e.parameter.secret) ? String(e.parameter.secret) : '';
    if (secret !== SYNC_SECRET) return jsonResponse_({ success: false, message: 'Unauthorized secret.' });
    var ss = SpreadsheetApp.getActiveSpreadsheet();
    var sheets = ss.getSheets();
    var out = [];
    for (var i = 0; i < sheets.length; i++) {
      var sh = sheets[i];
      var name = sh.getName();
      if (isIgnoredTab_(name)) continue;
      var lastRow = sh.getLastRow();
      var lastCol = sh.getLastColumn();
      if (lastRow < 1 || lastCol < 1) continue;
      var values = sh.getRange(1, 1, lastRow, lastCol).getDisplayValues();
      var headerIdx = findHeaderRowIndex_(values);
      if (headerIdx === -1) continue;
      var headers = values[headerIdx] || [];
      var rows = [];
      for (var r = headerIdx + 1; r < values.length; r++) {
        var row = values[r];
        var hasData = row.some(function(cell) { return String(cell || '').trim() !== ''; });
        if (!hasData) continue;
        rows.push({ row_number: r + 1, values: row });
      }
      out.push({ sheet_name: name, headers: headers, rows: rows });
    }
    return jsonResponse_({ success: true, spreadsheet_id: ss.getId(), spreadsheet_name: ss.getName(), sheets: out });
  } catch (err) {
    return jsonResponse_({ success: false, message: String(err) });
  }
}

function doPost(e) {
  try {
    var body = JSON.parse((e && e.postData && e.postData.contents) ? e.postData.contents : '{}');
    if (String(body.secret || '') !== SYNC_SECRET) return jsonResponse_({ success: false, message: 'Unauthorized secret.' });
    var ss = SpreadsheetApp.getActiveSpreadsheet();
    var sheetName = String(body.sheet_name || ss.getSheets()[0].getName()).trim();
    var sh = ss.getSheetByName(sheetName);
    if (!sh) {
      sh = ss.insertSheet(sheetName);
      sh.appendRow(['Job Opening','First Name','Last Name','Email','Mobile','Current Location','Total Experience','Current Company','Current Salary','Expected Salary','Notice Period','Skills','LinkedIn URL','Portfolio URL','Cover Letter / Remarks','Stage','Applied Date','Offer Date','Joining Date']);
    }

    if (body.action === 'delete') {
      var delRow = parseInt(body.row_number, 10);
      if (delRow >= 2 && delRow <= sh.getLastRow()) {
        sh.deleteRow(delRow);
        return jsonResponse_({ success: true, deleted_row: delRow });
      }
      return jsonResponse_({ success: false, message: 'Row not found for deletion.' });
    }

    if (body.action === 'upsert') {
      var rec = body.record || {};
      var lastCol = Math.max(sh.getLastColumn(), 1);
      var scanRows = Math.min(5, Math.max(sh.getLastRow(), 1));
      var topVals = sh.getRange(1, 1, scanRows, lastCol).getDisplayValues();
      var headerIdx = findHeaderRowIndex_(topVals);
      if (headerIdx === -1) headerIdx = 0;
      var headers = topVals[headerIdx] || [];
      var targetRow = parseInt(body.row_number, 10);
      var isUpdate = (targetRow > (headerIdx + 1) && targetRow <= sh.getLastRow());
      var existingRow = isUpdate ? sh.getRange(targetRow, 1, 1, lastCol).getValues()[0] : new Array(lastCol).fill('');

      for (var c = 0; c < headers.length; c++) {
        var h = String(headers[c] || '').trim().toLowerCase();
        if (!h) continue;
        if (h === 'manager' || h === 'hiring mgr.' || h === 'hiring mgr' || h === 'hiring manager') existingRow[c] = rec.manager || '';
        else if (h === 'recruiter' || h === 'hr') existingRow[c] = rec.recruiter || '';
        else if (h === 'open date' || h === 'opening date') existingRow[c] = rec.open_date || '';
        else if (h === 'source' || h === 'channel') existingRow[c] = rec.source || '';
        else if (h === 'candidate name' || h === 'name' || h === 'full name') existingRow[c] = rec.full_name || '';
        else if (h === 'first name') existingRow[c] = rec.first_name || '';
        else if (h === 'last name') existingRow[c] = rec.last_name || '';
        else if (h === 'email' || h === 'email id') existingRow[c] = rec.email || '';
        else if (h === 'contact' || h === 'contact no.' || h === 'contact no' || h === 'mobile' || h === 'phone') existingRow[c] = rec.mobile || '';
        else if (h === 'department' || h === 'dept' || h === 'dept.') existingRow[c] = rec.department || sheetName;
        else if (h === 'position' || h === 'designation' || h === 'job opening' || h === 'role') existingRow[c] = rec.job_opening || '';
        else if (h === 'shortlisted' || h === 'open' || h === 'stage' || h === 'status') existingRow[c] = rec.stage || '';
        else if (h === 'native /current location' || h === 'current location' || h === 'location') existingRow[c] = rec.location || '';
        else if (h === 'remarks' || h === 'remark' || h === 'cover letter / remarks') existingRow[c] = rec.remarks || '';
        else if (h === 'current salary' || h === 'in hand salary') existingRow[c] = rec.current_salary || '';
        else if (h === 'expected salary') existingRow[c] = rec.expected_salary || '';
        else if (h === 'exp' || h === 'total experience' || h === 'experience') existingRow[c] = rec.experience || '';
        else if (h === 'current company') existingRow[c] = rec.current_company || '';
        else if (h === 'notice period') existingRow[c] = rec.notice_period || '';
        else if (h === 'skills') existingRow[c] = rec.skills || '';
        else if (h === 'linkedin url' || h === 'linkedin') existingRow[c] = rec.linkedin_url || '';
        else if (h === 'cv' || h === 'portfolio url') existingRow[c] = rec.cv_url || '';
        else if (h === 'calling date' || h === 'applied date') { if (!existingRow[c] || rec.applied_date) existingRow[c] = rec.applied_date || existingRow[c] || ''; }
        else if (h === 'interview date' || h === 'interview date/time') existingRow[c] = rec.interview_date || '';
        else if (h === 'offer date') existingRow[c] = rec.offer_date || '';
        else if (h === 'joining date') existingRow[c] = rec.joining_date || '';
        else if (h === 'communication') existingRow[c] = rec.communication || '';
        else if (h === 'comment' || h === 'comments') existingRow[c] = rec.comment || '';
        else if (h === 'joined' && (rec.stage === 'Hired' || rec.stage === 'Joined' || rec.stage === 'Rejected' || rec.stage === 'Offered' || rec.stage === 'Interview')) existingRow[c] = rec.stage === 'Hired' ? 'Joined' : rec.stage;
      }

      if (isUpdate) {
        sh.getRange(targetRow, 1, 1, lastCol).setValues([existingRow]);
        return jsonResponse_({ success: true, row_number: targetRow });
      } else {
        // Find the last non-empty row in the Candidate Name / First Name column so we insert right below the last candidate (not below empty formatted rows)
        var nameCol = -1;
        var snoCol = -1;
        for (var hc = 0; hc < headers.length; hc++) {
          var hl = String(headers[hc] || '').trim().toLowerCase();
          if (nameCol === -1 && (hl === 'candidate name' || hl === 'first name' || hl === 'name')) nameCol = hc + 1;
          if (snoCol === -1 && (hl === 's.no' || hl === 's.n' || hl === 'sno' || hl === 'sr no')) snoCol = hc;
        }
        var insertRow = headerIdx + 2;
        if (nameCol > 0 && sh.getLastRow() > headerIdx + 1) {
          var nameVals = sh.getRange(headerIdx + 2, nameCol, sh.getLastRow() - (headerIdx + 1), 1).getDisplayValues();
          for (var nr = nameVals.length - 1; nr >= 0; nr--) {
            if (String(nameVals[nr][0] || '').trim() !== '') {
              insertRow = headerIdx + 2 + nr + 1;
              break;
            }
          }
        } else {
          insertRow = sh.getLastRow() + 1;
        }
        if (snoCol >= 0 && !existingRow[snoCol]) {
          existingRow[snoCol] = Math.max(1, insertRow - (headerIdx + 1));
        }
        sh.getRange(insertRow, 1, 1, lastCol).setValues([existingRow]);
        return jsonResponse_({ success: true, row_number: insertRow });
      }
    }

    return jsonResponse_({ success: false, message: 'Unknown action.' });
  } catch (err) {
    return jsonResponse_({ success: false, message: String(err) });
  }
}

function jsonResponse_(obj) {
  return ContentService.createTextOutput(JSON.stringify(obj)).setMimeType(ContentService.MimeType.JSON);
}
JS;
    }

    // -------------------------------------------------------------------------
    // Internal parsing & mapping helpers
    // -------------------------------------------------------------------------

    private function recordSyncError(int $configId, string $error): void
    {
        DB::table('recruitment_sheet_configs')->where('id', $configId)->update([
            'last_sync_error' => mb_substr($error, 0, 1000),
            'updated_at' => now(),
        ]);
    }

    private function mapHeaders(array $headers): array
    {
        $map = [];
        foreach ($headers as $idx => $raw) {
            $norm = strtolower(preg_replace('/\s+/', ' ', trim((string) $raw)));
            if ($norm === '') {
                continue;
            }
            foreach (self::HEADER_ALIASES as $field => $aliases) {
                if (in_array($norm, $aliases, true) && ! isset($map[$field])) {
                    $map[$field] = $idx;
                    break;
                }
            }
        }
        return $map;
    }

    private function parseSheetRow(string $sheetName, int $rowNumber, array $values, array $colMap, ?string $fallbackJobTitle): ?array
    {
        $get = function (string $field) use ($values, $colMap): string {
            if (! isset($colMap[$field])) {
                return '';
            }
            $v = $values[$colMap[$field]] ?? null;
            if ($v === null) {
                return '';
            }
            return trim((string) $v);
        };

        $fullName = $get('full_name');
        $firstName = $get('first_name');
        $lastName = $get('last_name');

        if ($firstName === '' && $fullName !== '') {
            $parts = preg_split('/\s+/', trim($fullName));
            $firstName = array_shift($parts) ?: '';
            $lastName = ! empty($parts) ? implode(' ', $parts) : '-';
        }
        if ($firstName === '') {
            return null; // Not a candidate row
        }
        if ($lastName === '') {
            $lastName = '-';
        }

        $mobile = $get('mobile');
        $email = $get('email');
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $digits = preg_replace('/\D+/', '', $mobile);
            $slug = $digits !== '' ? substr($digits, 0, 15) : (strtolower(preg_replace('/[^a-z0-9]/i', '', $sheetName)) . '_r' . $rowNumber);
            $email = 'sheet_' . $slug . '@recruitment.local';
        }

        $jobTitle = $get('job_opening') ?: ($fallbackJobTitle ?: '');
        $department = $get('department') ?: $sheetName;

        $remarks = $get('remarks');
        $comment = $get('comment');
        $comm = $get('communication');
        $remarkParts = array_filter([$remarks, $comm !== '' ? "Communication: {$comm}" : '', $comment !== '' ? "Comment: {$comment}" : '']);
        $combinedRemarks = implode("\n", $remarkParts);

        $skills = $get('skills');
        $source = $get('source');
        if ($skills === '' && $source !== '') {
            $skills = 'Source: ' . $source;
        }

        $extra = array_filter([
            'sno' => $get('sno'),
            'manager' => $get('manager'),
            'recruiter' => $get('recruiter'),
            'open_date' => $get('open_date'),
            'source' => $source,
            'interview_date' => $get('interview_date'),
            'joined' => $get('joined'),
            'communication' => $comm,
            'comment' => $comment,
        ], fn ($v) => $v !== '');

        return [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'mobile' => $mobile !== '' ? $mobile : 'N/A',
            'job_title' => $jobTitle,
            'department' => $department,
            'location' => $get('location'),
            'experience' => $get('experience'),
            'current_company' => $get('current_company'),
            'current_salary' => $get('current_salary'),
            'expected_salary' => $get('expected_salary'),
            'notice_period' => $get('notice_period'),
            'skills' => $skills,
            'linkedin_url' => $this->sanitizeUrl($get('linkedin_url')),
            'cv_url' => $this->sanitizeUrl($get('cv_url')),
            'remarks' => $combinedRemarks,
            'stage_raw' => $get('shortlisted'),
            'joined_raw' => $get('joined'),
            'interview_date_raw' => $get('interview_date'),
            'applied_date' => $this->parseDate($values[$colMap['calling_date'] ?? -1] ?? null),
            'offer_date' => $this->parseDate($values[$colMap['offer_date'] ?? -1] ?? null),
            'joining_date' => $this->parseDate($values[$colMap['joining_date'] ?? -1] ?? null),
            'extra' => $extra,
        ];
    }

    private function resolveJobOpeningId(string $title, string $departmentName, array &$jobOpeningsCache, array &$departmentsCache): int
    {
        $norm = strtolower(trim($title));
        if (isset($jobOpeningsCache[$norm])) {
            return $jobOpeningsCache[$norm];
        }

        $deptNorm = strtolower(trim($departmentName));
        $deptId = $departmentsCache[$deptNorm] ?? null;
        if (! $deptId && $deptNorm !== '') {
            $dept = Category::create([
                'name' => mb_substr($departmentName, 0, 190),
                'business_id' => 1,
                'category_type' => 'hrm_department',
                'created_by' => 1,
                'parent_id' => 0,
            ]);
            $deptId = $dept->id;
            $departmentsCache[$deptNorm] = $deptId;
        }

        $jo = JobOpening::create([
            'title' => mb_substr($title, 0, 190),
            'department_id' => $deptId ?: 1,
            'no_of_positions' => 1,
            'job_type' => 'Full-time',
            'status' => 'Open',
            'created_by' => 1,
        ]);

        $jobOpeningsCache[$norm] = $jo->id;
        return $jo->id;
    }

    private function resolveStageId(string $stageRaw, string $joinedRaw, string $interviewRaw, $stagesByName, ?int $defaultStageId): ?int
    {
        $joinedNorm = strtolower(trim($joinedRaw));
        if (in_array($joinedNorm, ['yes', 'joined', 'hired', '1', 'true'], true)) {
            return optional($stagesByName->get('hired'))->id ?? $defaultStageId;
        }

        $s = strtolower(trim($stageRaw));
        if ($s !== '') {
            if (str_contains($s, 'reject') || str_contains($s, 'not fit') || str_contains($s, 'drop')) {
                return optional($stagesByName->get('rejected'))->id ?? $defaultStageId;
            }
            if (str_contains($s, 'hire') || str_contains($s, 'join')) {
                return optional($stagesByName->get('hired'))->id ?? $defaultStageId;
            }
            if (str_contains($s, 'offer')) {
                return optional($stagesByName->get('offered'))->id ?? $defaultStageId;
            }
            if (str_contains($s, 'interview')) {
                return optional($stagesByName->get('interview'))->id ?? $defaultStageId;
            }
            if (str_contains($s, 'shortlist') || str_contains($s, 'screen')) {
                return optional($stagesByName->get('screening'))->id ?? $defaultStageId;
            }
            if (str_contains($s, 'submit')) {
                return optional($stagesByName->get('submissions'))->id ?? $defaultStageId;
            }
            if (str_contains($s, 'archive')) {
                return optional($stagesByName->get('archived'))->id ?? $defaultStageId;
            }
            if ($stagesByName->has($s)) {
                return $stagesByName->get($s)->id;
            }
        }

        if (trim($interviewRaw) !== '' && strtolower(trim($interviewRaw)) !== 'na') {
            return optional($stagesByName->get('interview'))->id ?? $defaultStageId;
        }

        return $defaultStageId;
    }

    private function resolveStatusFromStageId(?int $stageId, $stagesByName): string
    {
        foreach ($stagesByName as $stage) {
            if ($stage->id === $stageId) {
                if (in_array($stage->name, ['Hired', 'Rejected', 'Archived'], true)) {
                    return $stage->name;
                }
            }
        }
        return 'Active';
    }

    private function parseDate($raw): ?Carbon
    {
        if ($raw === null || $raw === '') {
            return null;
        }
        try {
            if (is_numeric($raw) && (float) $raw > 20000 && (float) $raw < 70000) {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $raw));
            }
            $str = trim((string) $raw);
            if ($str === '' || in_array(strtolower($str), ['na', 'n/a', '-', 'null'], true)) {
                return null;
            }
            foreach (['d-m-Y', 'd-m-y', 'd/m/Y', 'd/m/y', 'Y-m-d', 'm/d/Y', 'd M Y', 'd-M-Y', 'd-M-y'] as $fmt) {
                try {
                    $dt = Carbon::createFromFormat($fmt, $str);
                    if ($dt && $dt->year >= 2000 && $dt->year <= 2035) {
                        return $dt;
                    }
                } catch (\Throwable $e) {
                }
            }
            $parsed = Carbon::parse($str);
            return ($parsed->year >= 2000 && $parsed->year <= 2035) ? $parsed : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function sanitizeUrl(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }
        if (filter_var($raw, FILTER_VALIDATE_URL)) {
            return $raw;
        }
        return null;
    }

    private function normalizeName(string $name): string
    {
        return strtolower(preg_replace('/[^a-z0-9]/i', '', $name));
    }

    private function normalizeMobile(string $mobile): string
    {
        $digits = preg_replace('/\D+/', '', $mobile);
        return strlen($digits) > 10 ? substr($digits, -10) : $digits;
    }
}
