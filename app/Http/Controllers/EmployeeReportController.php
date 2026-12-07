<?php

namespace App\Http\Controllers;

use App\EmployeeReport;
use App\EmployeeReportPoint;
use App\Utils\ModuleUtil;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class EmployeeReportController extends Controller
{
    protected $moduleUtil;

    public function __construct(ModuleUtil $moduleUtil)
    {
        $this->moduleUtil = $moduleUtil;
    }

    public function index()
    {
        $this->authorizeEmployeeReportAccess();
        $business_id = $this->businessId();

        if (request()->ajax()) {
            $reports = EmployeeReport::leftJoin('users as creator', 'employee_reports.created_by', '=', 'creator.id')
                ->where('employee_reports.business_id', $business_id)
                ->select([
                    'employee_reports.id',
                    'employee_reports.name',
                    'employee_reports.created_at',
                    DB::raw("CONCAT(COALESCE(creator.surname, ''),' ',COALESCE(creator.first_name, ''),' ',COALESCE(creator.last_name,'')) as created_by_name"),
                ])
                ->orderBy('employee_reports.id', 'desc');

            return DataTables::of($reports)
                ->editColumn('created_at', function ($row) {
                    return ! empty($row->created_at) ? date('d-m-Y h:i A', strtotime($row->created_at)) : '';
                })
                ->editColumn('created_by_name', function ($row) {
                    return trim($row->created_by_name) ?: '-';
                })
                ->addColumn('points_count', function ($row) {
                    $total = EmployeeReportPoint::where('employee_report_id', $row->id)->count();
                    $headings = EmployeeReportPoint::where('employee_report_id', $row->id)
                        ->where('row_type', EmployeeReportPoint::TYPE_HEADING)
                        ->count();

                    return $total - $headings.' points'.($headings ? ' ('.$headings.' headings)' : '');
                })
                ->addColumn('action', function ($row) {
                    $showUrl = action([self::class, 'show'], [$row->id]);
                    $editUrl = action([self::class, 'edit'], [$row->id]);
                    $deleteUrl = action([self::class, 'destroy'], [$row->id]);

                    return '<a href="'.$showUrl.'" class="btn btn-xs btn-info">View</a> '.
                        '<a href="'.$editUrl.'" class="btn btn-xs btn-warning">Edit</a> '.
                        '<button type="button" class="btn btn-xs btn-danger delete_employee_report" data-href="'.$deleteUrl.'">Delete</button>';
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('employee_reports.index');
    }

    public function create()
    {
        $this->authorizeEmployeeReportAccess();

        return view('employee_reports.create');
    }

    public function store(Request $request)
    {
        $this->authorizeEmployeeReportAccess();
        $business_id = $this->businessId();

        DB::transaction(function () use ($request, $business_id) {
            $data = $this->validateHeader($request);
            $data['business_id'] = $business_id;
            $data['created_by'] = $request->session()->get('user.id');
            $data['updated_by'] = $request->session()->get('user.id');

            $employeeReport = EmployeeReport::create($data);
            $this->syncPoints($employeeReport, $request);
        });

        return redirect()->route('employee-reports.index')
            ->with('status', ['success' => 1, 'msg' => 'Employee report created successfully.']);
    }

    public function show($id)
    {
        $this->authorizeEmployeeReportAccess();
        $employeeReport = $this->loadEmployeeReport($id);

        return view('employee_reports.show', compact('employeeReport'));
    }

    public function edit($id)
    {
        $this->authorizeEmployeeReportAccess();
        $employeeReport = $this->loadEmployeeReport($id);

        return view('employee_reports.edit', compact('employeeReport'));
    }

    public function update(Request $request, $id)
    {
        $this->authorizeEmployeeReportAccess();
        $employeeReport = EmployeeReport::where('business_id', $this->businessId())->findOrFail($id);

        DB::transaction(function () use ($request, $employeeReport) {
            $data = $this->validateHeader($request);
            $data['updated_by'] = $request->session()->get('user.id');
            $employeeReport->update($data);
            $employeeReport->points()->delete();
            $this->syncPoints($employeeReport, $request);
        });

        return redirect()->route('employee-reports.index')
            ->with('status', ['success' => 1, 'msg' => 'Employee report updated successfully.']);
    }

    public function destroy($id)
    {
        $this->authorizeEmployeeReportAccess();
        $employeeReport = EmployeeReport::where('business_id', $this->businessId())->findOrFail($id);
        $employeeReport->points()->delete();
        $employeeReport->delete();

        if (request()->ajax()) {
            return ['success' => 1, 'msg' => 'Employee report deleted successfully.'];
        }

        return redirect()->route('employee-reports.index')
            ->with('status', ['success' => 1, 'msg' => 'Employee report deleted successfully.']);
    }

    private function validateHeader(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'points' => ['nullable', 'array'],
            'points.*.row_type' => ['nullable', 'in:heading,point'],
            'points.*.text' => ['nullable', 'string'],
        ]);

        $points = $this->normalizePoints($request->input('points', []));
        if (! collect($points)->contains('row_type', EmployeeReportPoint::TYPE_POINT)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'points' => ['At least one report point (under a heading) is required.'],
            ]);
        }

        return ['name' => $validated['name']];
    }

    private function normalizePoints(array $rows): array
    {
        $output = [];
        foreach ($rows as $row) {
            $row_type = ($row['row_type'] ?? EmployeeReportPoint::TYPE_POINT) === EmployeeReportPoint::TYPE_HEADING
                ? EmployeeReportPoint::TYPE_HEADING
                : EmployeeReportPoint::TYPE_POINT;
            $text = trim((string) ($row['text'] ?? $row['point'] ?? ''));
            if ($text === '') {
                continue;
            }
            $output[] = [
                'row_type' => $row_type,
                'text' => $text,
            ];
        }

        return $output;
    }

    private function syncPoints(EmployeeReport $employeeReport, Request $request): void
    {
        $rows = $this->normalizePoints($request->input('points', []));
        $order = 0;
        foreach ($rows as $row) {
            EmployeeReportPoint::create([
                'employee_report_id' => $employeeReport->id,
                'row_type' => $row['row_type'],
                'point' => $row['text'],
                'sort_order' => $order++,
            ]);
        }
    }

    private function loadEmployeeReport($id): EmployeeReport
    {
        return EmployeeReport::with(['points', 'createdBy'])
            ->where('business_id', $this->businessId())
            ->findOrFail($id);
    }

    private function businessId(): int
    {
        return (int) request()->session()->get('user.business_id');
    }

    private function authorizeEmployeeReportAccess(): void
    {
        $is_admin = $this->moduleUtil->is_admin(auth()->user(), request()->session()->get('user.business_id'));
        if (! $is_admin && ! auth()->user()->can('employee_report.access')) {
            abort(403, 'Unauthorized action.');
        }
    }
}
