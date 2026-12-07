<?php

namespace App\Http\Controllers;

use App\Category;
use App\EmployeeDailyReport;
use App\EmployeeDailyReportItem;
use App\EmployeeReport;
use App\EmployeeReportPoint;
use App\User;
use App\Utils\ModuleUtil;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class EmployeeDailyReportController extends Controller
{
    protected $moduleUtil;

    public function __construct(ModuleUtil $moduleUtil)
    {
        $this->moduleUtil = $moduleUtil;
    }

    public function index()
    {
        $this->authorizeAccess();
        $business_id = $this->businessId();

        if (request()->ajax()) {
            $reports = EmployeeDailyReport::leftJoin('users as employee', 'employee_daily_reports.user_id', '=', 'employee.id')
                ->leftJoin('employee_reports', 'employee_daily_reports.employee_report_id', '=', 'employee_reports.id')
                ->leftJoin('users as creator', 'employee_daily_reports.created_by', '=', 'creator.id')
                ->leftJoin('categories as department', 'employee_daily_reports.department_id', '=', 'department.id')
                ->where('employee_daily_reports.business_id', $business_id)
                ->select([
                    'employee_daily_reports.id',
                    'employee_daily_reports.report_date',
                    'employee_daily_reports.shift_time',
                    'employee_daily_reports.created_at',
                    DB::raw("CONCAT(COALESCE(employee.surname, ''),' ',COALESCE(employee.first_name, ''),' ',COALESCE(employee.last_name,'')) as employee_name"),
                    'employee_reports.name as report_name',
                    'department.name as department_name',
                    DB::raw("CONCAT(COALESCE(creator.surname, ''),' ',COALESCE(creator.first_name, ''),' ',COALESCE(creator.last_name,'')) as created_by_name"),
                ])
                ->orderBy('employee_daily_reports.id', 'desc');

            if (! $this->isAdmin()) {
                $reports->where('employee_daily_reports.user_id', auth()->id());
            }

            return DataTables::of($reports)
                ->editColumn('report_date', function ($row) {
                    return ! empty($row->report_date) ? date('d-m-Y', strtotime($row->report_date)) : '-';
                })
                ->editColumn('shift_time', function ($row) {
                    return EmployeeDailyReport::shiftTimeLabel($row->shift_time);
                })
                ->editColumn('created_at', function ($row) {
                    return ! empty($row->created_at) ? date('d-m-Y h:i A', strtotime($row->created_at)) : '';
                })
                ->editColumn('employee_name', function ($row) {
                    return trim($row->employee_name) ?: '-';
                })
                ->editColumn('department_name', function ($row) {
                    return trim($row->department_name ?? '') ?: '-';
                })
                ->editColumn('created_by_name', function ($row) {
                    return trim($row->created_by_name) ?: '-';
                })
                ->addColumn('action', function ($row) {
                    $showUrl = action([self::class, 'show'], [$row->id]);
                    $editUrl = action([self::class, 'edit'], [$row->id]);
                    $deleteUrl = action([self::class, 'destroy'], [$row->id]);

                    $downloadWordUrl = route('employee-daily-reports.download-word', $row->id);
                    $downloadPdfUrl = route('employee-daily-reports.download-pdf', $row->id);

                    return '<a href="'.$showUrl.'" class="btn btn-xs btn-info"><i class="fa fa-eye"></i> View</a> '.
                        '<a href="'.$downloadWordUrl.'" class="btn btn-xs btn-success" target="_blank" title="Docs"><i class="fa fa-file-word-o"></i> DOC </a> '.
                        '<a href="'.$downloadPdfUrl.'" class="btn btn-xs btn-default" target="_blank" title="PDF"><i class="fa fa-file-pdf-o"></i> PDF </a> '.
                        '<a href="'.$editUrl.'" class="btn btn-xs btn-warning">Edit</a> '.
                        '<button type="button" class="btn btn-xs btn-danger delete_employee_daily_report" data-href="'.$deleteUrl.'">Delete</button>';
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('employee_daily_reports.index');
    }

    public function create()
    {
        $this->authorizeAccess();

        return view('employee_daily_reports.create', $this->formViewData());
    }

    public function store(Request $request)
    {
        $this->authorizeAccess();
        $business_id = $this->businessId();

        DB::transaction(function () use ($request, $business_id) {
            $data = $this->validatePayload($request, $business_id);
            $data['business_id'] = $business_id;
            $data['created_by'] = $request->session()->get('user.id');
            $data['updated_by'] = $request->session()->get('user.id');

            $report = EmployeeDailyReport::create($data);
            $this->syncItems($report, $request, $business_id);
        });

        return redirect()->route('employee-daily-reports.index')
            ->with('status', ['success' => 1, 'msg' => 'Employee daily report created successfully.']);
    }

    public function show($id)
    {
        $this->authorizeAccess();
        $report = $this->loadReport($id);

        return view('employee_daily_reports.show', compact('report'));
    }

    public function downloadWord($id)
    {
        $this->authorizeAccess();
        $report = $this->loadReport($id);

        $html = view('employee_daily_reports.download_word', compact('report'))->render();
        $filename = $this->dailyReportDownloadFilename($report, 'doc');

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-word',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'max-age=0, no-cache',
            'Pragma' => 'public',
        ]);
    }

    public function downloadPdf($id)
    {
        $this->authorizeAccess();
        $report = $this->loadReport($id);

        $html = view('employee_daily_reports.download_pdf', compact('report'))->render();
        $mpdf = $this->getMpdf();
        $mpdf->WriteHTML($html);

        $filename = $this->dailyReportDownloadFilename($report, 'pdf');

        return $mpdf->Output($filename, 'D');
    }

    public function edit($id)
    {
        $this->authorizeAccess();
        $report = $this->loadReport($id);

        return view('employee_daily_reports.edit', array_merge(
            $this->formViewData($report),
            compact('report')
        ));
    }

    public function update(Request $request, $id)
    {
        $this->authorizeAccess();
        $business_id = $this->businessId();
        $report = $this->loadReport($id);

        DB::transaction(function () use ($request, $report, $business_id) {
            $data = $this->validatePayload($request, $business_id);
            $data['updated_by'] = $request->session()->get('user.id');
            $report->update($data);
            $report->items()->delete();
            $this->syncItems($report, $request, $business_id);
        });

        return redirect()->route('employee-daily-reports.index')
            ->with('status', ['success' => 1, 'msg' => 'Employee daily report updated successfully.']);
    }

    public function destroy($id)
    {
        $this->authorizeAccess();
        $report = $this->loadReport($id);
        $report->items()->delete();
        $report->delete();

        if (request()->ajax()) {
            return ['success' => 1, 'msg' => 'Employee daily report deleted successfully.'];
        }

        return redirect()->route('employee-daily-reports.index')
            ->with('status', ['success' => 1, 'msg' => 'Employee daily report deleted successfully.']);
    }

    public function reportPoints($employee_report_id)
    {
        $this->authorizeAccess();
        $business_id = $this->businessId();

        $employeeReport = EmployeeReport::with('points')
            ->where('business_id', $business_id)
            ->findOrFail($employee_report_id);

        return response()->json([
            'points' => $employeeReport->points->map(function ($point) {
                return [
                    'id' => $point->id,
                    'row_type' => $point->row_type ?? EmployeeReportPoint::TYPE_POINT,
                    'point' => $point->point,
                ];
            })->values(),
        ]);
    }

    private function formViewData(?EmployeeDailyReport $report = null): array
    {
        $business_id = $this->businessId();
        $employees = $this->employeesForDropdown();
        $employeeReports = EmployeeReport::where('business_id', $business_id)
            ->orderBy('name')
            ->pluck('name', 'id');
        $is_admin = $this->isAdmin();
        $items_by_point = [];

        if ($report) {
            foreach ($report->items as $item) {
                $items_by_point[$item->employee_report_point_id] = [
                    'is_checked' => (bool) $item->is_checked,
                    'remark' => $item->remark ?? '',
                    'action' => $item->action ?? '',
                ];
            }
        }

        $shift_times = $this->shiftTimeOptions();
        $employee_department_map = $this->employeeDepartmentMap($business_id, $employees);

        return compact('employees', 'employeeReports', 'is_admin', 'items_by_point', 'shift_times', 'employee_department_map');
    }

    private function employeeDepartmentMap(int $business_id, $employees): array
    {
        $employee_ids = collect($employees)->keys()->map(function ($id) {
            return (int) $id;
        })->filter()->values()->all();

        if (empty($employee_ids)) {
            return [];
        }

        return User::where('business_id', $business_id)
            ->whereIn('id', $employee_ids)
            ->with(['department'])
            ->get()
            ->mapWithKeys(function ($user) {
                $department_name = optional($user->department)->name ?: '-';

                return [(int) $user->id => [
                    'department_id' => $user->essentials_department_id ? (int) $user->essentials_department_id : null,
                    'department_name' => $department_name,
                ]];
            })
            ->all();
    }

    private function shiftTimeOptions(): array
    {
        return array_merge(
            ['' => __('messages.please_select')],
            EmployeeDailyReport::SHIFT_TIME_LABELS
        );
    }

    private function validatePayload(Request $request, int $business_id): array
    {
        $user_id = $this->isAdmin()
            ? (int) $request->input('user_id')
            : (int) auth()->id();

        $validated = $request->validate([
            'employee_report_id' => ['required', 'integer'],
            'report_date' => ['nullable', 'date'],
            'shift_time' => ['nullable', 'string', 'max:100'],
            'department_id' => ['nullable', 'integer'],
            'items' => ['nullable', 'array'],
            'items.*.employee_report_point_id' => ['required', 'integer'],
            'items.*.is_checked' => ['nullable'],
            'items.*.remark' => ['nullable', 'string', 'max:1000'],
            'items.*.action' => ['nullable', 'string', 'max:1000'],
        ]);

        $employeeReport = EmployeeReport::where('business_id', $business_id)
            ->find($validated['employee_report_id']);
        if (! $employeeReport) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'employee_report_id' => ['Invalid employee report selected.'],
            ]);
        }

        $employee = User::where('business_id', $business_id)->where('id', $user_id)->first();
        if (! $employee) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'user_id' => ['Invalid employee selected.'],
            ]);
        }

        if (! $this->isAdmin() && $user_id !== (int) auth()->id()) {
            abort(403, 'Unauthorized action.');
        }

        $department_id = ! empty($validated['department_id'])
            ? (int) $validated['department_id']
            : (int) ($employee->essentials_department_id ?? 0);

        if ($department_id > 0) {
            $department_exists = Category::where('business_id', $business_id)
                ->where('category_type', 'hrm_department')
                ->where('id', $department_id)
                ->exists();
            if (! $department_exists) {
                $department_id = null;
            }
        } else {
            $department_id = null;
        }

        return [
            'user_id' => $user_id,
            'department_id' => $department_id,
            'employee_report_id' => (int) $validated['employee_report_id'],
            'report_date' => $validated['report_date'] ?? null,
            'shift_time' => $validated['shift_time'] ?? null,
        ];
    }

    private function syncItems(EmployeeDailyReport $report, Request $request, int $business_id): void
    {
        $employeeReport = EmployeeReport::with('points')
            ->where('business_id', $business_id)
            ->findOrFail($report->employee_report_id);

        $point_map = $employeeReport->points->keyBy('id');
        $submitted = collect($request->input('items', []))->keyBy('employee_report_point_id');

        foreach ($point_map as $point) {
            $is_heading = ($point->row_type ?? EmployeeReportPoint::TYPE_POINT) === EmployeeReportPoint::TYPE_HEADING;
            $row = $submitted->get($point->id, []);

            EmployeeDailyReportItem::create([
                'employee_daily_report_id' => $report->id,
                'employee_report_point_id' => $point->id,
                'row_type' => $point->row_type ?? EmployeeReportPoint::TYPE_POINT,
                'point_text' => $point->point,
                'is_checked' => $is_heading ? false : ! empty($row['is_checked']),
                'remark' => $is_heading ? null : trim((string) ($row['remark'] ?? '')),
                'action' => $is_heading ? null : trim((string) ($row['action'] ?? '')),
            ]);
        }
    }

    private function dailyReportDownloadFilename(EmployeeDailyReport $report, string $extension): string
    {
        $employee_slug = 'report';
        if ($report->employee) {
            $employee_slug = preg_replace('/[^a-zA-Z0-9_-]+/', '_', trim($report->employee->user_full_name ?? 'employee'));
        }

        return 'employee_daily_report_'.$employee_slug.'_'.$report->id.'.'.$extension;
    }

    private function loadReport($id): EmployeeDailyReport
    {
        $query = EmployeeDailyReport::with(['items', 'employee.department', 'department', 'employeeReport', 'createdBy'])
            ->where('business_id', $this->businessId());

        if (! $this->isAdmin()) {
            $query->where('user_id', auth()->id());
        }

        return $query->findOrFail($id);
    }

    private function employeesForDropdown()
    {
        $business_id = $this->businessId();

        if ($this->isAdmin()) {
            return User::forDropdown($business_id, false, false, false);
        }

        $user = auth()->user();
        $name = trim(($user->surname ?? '').' '.($user->first_name ?? '').' '.($user->last_name ?? ''));

        return collect([$user->id => $name ?: $user->username]);
    }

    private function businessId(): int
    {
        return (int) request()->session()->get('user.business_id');
    }

    private function isAdmin(): bool
    {
        return $this->moduleUtil->is_admin(auth()->user(), request()->session()->get('user.business_id'));
    }

    private function authorizeAccess(): void
    {
        $is_admin = $this->isAdmin();
        if (! $is_admin && ! auth()->user()->can('employee_report.access')) {
            abort(403, 'Unauthorized action.');
        }
    }
}
