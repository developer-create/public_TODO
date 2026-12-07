<?php

namespace App\Http\Controllers;

use App\ManagementDailyReport;
use App\User;
use App\Utils\ModuleUtil;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class ManagementDailyReportController extends Controller
{
    protected $moduleUtil;

    public function __construct(ModuleUtil $moduleUtil)
    {
        $this->moduleUtil = $moduleUtil;
    }

    public function index()
    {
        $this->authorizeMdrAccess();

        if (request()->ajax()) {
            $reports = ManagementDailyReport::leftJoin('users as prepared_by', 'management_daily_reports.prepared_by_user_id', '=', 'prepared_by.id')
                ->leftJoin('users as creator', 'management_daily_reports.created_by', '=', 'creator.id')
                ->select([
                    'management_daily_reports.id',
                    'management_daily_reports.report_date',
                    'management_daily_reports.department',
                    'management_daily_reports.created_at',
                    DB::raw("CONCAT(COALESCE(prepared_by.surname, ''),' ',COALESCE(prepared_by.first_name, ''),' ',COALESCE(prepared_by.last_name,'')) as prepared_by_name"),
                    DB::raw("CONCAT(COALESCE(creator.surname, ''),' ',COALESCE(creator.first_name, ''),' ',COALESCE(creator.last_name,'')) as created_by_name"),
                ])
                ->orderBy('management_daily_reports.report_date', 'desc')
                ->orderBy('management_daily_reports.id', 'desc');

            if (request()->filled('prepared_by_user_id')) {
                $reports->where('management_daily_reports.prepared_by_user_id', request()->input('prepared_by_user_id'));
            }

            if (request()->filled('department')) {
                $reports->where('management_daily_reports.department', request()->input('department'));
            }

            if (request()->filled('start_date') && request()->filled('end_date')) {
                $reports->whereBetween(DB::raw('date(management_daily_reports.report_date)'), [
                    request()->input('start_date'),
                    request()->input('end_date'),
                ]);
            }

            return DataTables::of($reports)
                ->editColumn('report_date', function ($row) {
                    return ! empty($row->report_date) ? date('d-m-Y', strtotime($row->report_date)) : '';
                })
                ->editColumn('created_at', function ($row) {
                    return ! empty($row->created_at) ? date('d-m-Y h:i A', strtotime($row->created_at)) : '';
                })
                ->editColumn('prepared_by_name', function ($row) {
                    return trim($row->prepared_by_name) ?: '-';
                })
                ->editColumn('created_by_name', function ($row) {
                    return trim($row->created_by_name) ?: '-';
                })
                ->addColumn('action', function ($row) {
                    $showUrl = action([\App\Http\Controllers\ManagementDailyReportController::class, 'show'], [$row->id]);
                    $editUrl = action([\App\Http\Controllers\ManagementDailyReportController::class, 'edit'], [$row->id]);
                    $deleteUrl = action([\App\Http\Controllers\ManagementDailyReportController::class, 'destroy'], [$row->id]);

                    return '<a href="'.$showUrl.'" class="btn btn-xs btn-info">View</a> '.
                        '<a href="'.$editUrl.'" class="btn btn-xs btn-warning">Edit</a> '.
                        '<button type="button" class="btn btn-xs btn-danger delete_mdr" data-href="'.$deleteUrl.'">Delete</button>';
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        $business_id = request()->session()->get('user.business_id');
        $users = User::forDropdown($business_id, false, false, true);
        $departments = ManagementDailyReport::whereNotNull('department')
            ->where('department', '!=', '')
            ->distinct()
            ->orderBy('department')
            ->pluck('department', 'department');

        return $this->renderMdrView('index', compact('users', 'departments'));
    }

    public function create()
    {
        $this->authorizeMdrAccess();

        $business_id = request()->session()->get('user.business_id');
        $users = User::forDropdown($business_id, false, false, true);

        return $this->renderMdrView('create', compact('users'));
    }

    public function store(Request $request)
    {
        $this->authorizeMdrAccess();

        $data = $this->validatePayload($request);
        $data['created_by'] = $request->session()->get('user.id');
        $data['updated_by'] = $request->session()->get('user.id');

        ManagementDailyReport::create($data);

        return redirect()->route('management-daily-reports.index')
            ->with('status', ['success' => 1, 'msg' => 'Management daily report created successfully.']);
    }

    public function show($id)
    {
        $this->authorizeMdrAccess();

        $report = ManagementDailyReport::with(['preparedBy', 'creator'])->findOrFail($id);

        return $this->renderMdrView('show', compact('report'));
    }

    public function edit($id)
    {
        $this->authorizeMdrAccess();

        $business_id = request()->session()->get('user.business_id');
        $users = User::forDropdown($business_id, false, false, true);
        $report = ManagementDailyReport::findOrFail($id);

        return $this->renderMdrView('edit', compact('report', 'users'));
    }

    public function update(Request $request, $id)
    {
        $this->authorizeMdrAccess();

        $report = ManagementDailyReport::findOrFail($id);
        $data = $this->validatePayload($request);
        $data['updated_by'] = $request->session()->get('user.id');

        $report->update($data);

        return redirect()->route('management-daily-reports.index')
            ->with('status', ['success' => 1, 'msg' => 'Management daily report updated successfully.']);
    }

    public function destroy($id)
    {
        $this->authorizeMdrAccess();

        $report = ManagementDailyReport::findOrFail($id);
        $report->delete();

        if (request()->ajax()) {
            return ['success' => 1, 'msg' => 'Management daily report deleted successfully.'];
        }

        return redirect()->route('management-daily-reports.index')
            ->with('status', ['success' => 1, 'msg' => 'Management daily report deleted successfully.']);
    }

    private function validatePayload(Request $request): array
    {
        $validated = $request->validate([
            'report_date' => ['required', 'date'],
            'prepared_by_user_id' => ['nullable', 'exists:users,id'],
            'department' => ['nullable', 'string', 'max:255'],
            'tasks_completed' => ['nullable', 'array'],
            'ongoing_tasks' => ['nullable', 'array'],
            'pending_tasks' => ['nullable', 'array'],
            'department_updates' => ['nullable', 'array'],
            'issues_risks' => ['nullable', 'array'],
            'management_support_required' => ['nullable', 'array'],
            'tomorrow_plan' => ['nullable', 'array'],
        ]);

        $validated['tasks_completed'] = $this->normalizeRows($request->input('tasks_completed', []), ['task', 'description', 'status']);
        $validated['ongoing_tasks'] = $this->normalizeRows($request->input('ongoing_tasks', []), ['task', 'owner', 'status', 'expected_completion']);
        $validated['pending_tasks'] = $this->normalizeRows($request->input('pending_tasks', []), ['task', 'responsible', 'delay_reason', 'action']);
        $validated['department_updates'] = $this->normalizeRows($request->input('department_updates', []), ['department', 'update', 'status']);
        $validated['issues_risks'] = $this->normalizeRows($request->input('issues_risks', []), ['issue', 'impact', 'action']);
        $validated['management_support_required'] = $this->normalizeRows($request->input('management_support_required', []), ['requirement', 'details']);
        $validated['tomorrow_plan'] = $this->normalizeRows($request->input('tomorrow_plan', []), ['priority_task', 'remarks']);

        return $validated;
    }

    private function normalizeRows(array $rows, array $keys): array
    {
        $output = [];
        foreach ($rows as $row) {
            $normalized = [];
            $hasAnyValue = false;
            foreach ($keys as $key) {
                $value = trim((string) ($row[$key] ?? ''));
                $normalized[$key] = $value;
                if ($value !== '') {
                    $hasAnyValue = true;
                }
            }
            if ($hasAnyValue) {
                $output[] = $normalized;
            }
        }

        return $output;
    }

    /**
     * Render MDR views with fallback names for live servers
     * where folder naming may differ (singular/plural/case).
     */
    private function renderMdrView(string $view, array $data = [])
    {
        $candidates = [
            'management_daily_reports.' . $view,
            'management_daily_report.' . $view,
            'Management_Daily_Reports.' . $view,
        ];

        foreach ($candidates as $candidate) {
            if (view()->exists($candidate)) {
                return view($candidate, $data);
            }
        }

        // Keep the original expected name in the exception context.
        return view('management_daily_reports.' . $view, $data);
    }

    private function authorizeMdrAccess(): void
    {
        $is_admin = $this->moduleUtil->is_admin(auth()->user(), request()->session()->get('user.business_id'));
        if (! $is_admin && ! auth()->user()->can('management_daily_report.access')) {
            abort(403, 'Unauthorized action.');
        }
    }
}
