<?php

namespace Modules\CertificateOfAnalysis\Http\Controllers;

use App\Utils\Util;
use Barryvdh\DomPDF\Facade as PDF;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\CertificateOfAnalysis\Entities\CertificateOfAnalysis;

class CertificateOfAnalysisController extends Controller
{
    public function __construct(protected Util $util)
    {
    }

    public function index()
    {
        $this->authorizeAccess();
        if (! $this->canViewAll() && ! $this->canViewOwn()) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = session()->get('user.business_id');
        $items = $this->applyViewScope(
            CertificateOfAnalysis::where('business_id', $business_id)
        )
            ->orderByDesc('id')
            ->paginate(25);

        return view('certificate_of_analysis::index', compact('items'));
    }

    public function create()
    {
        $this->authorizeAccess();
        if (! $this->canCreate()) {
            abort(403, 'Unauthorized action.');
        }

        $coa = new CertificateOfAnalysis([
            'company_name' => 'JITAL SOLUTION',
            'document_title' => 'Certificate of Analysis (Client Copy)',
            'key_results' => [
                ['parameter' => '', 'specification' => '', 'result' => ''],
            ],
            'footer_authorized_line' => 'Authorized by JITAL SOLUTION Pvt Ltd',
        ]);

        return view('certificate_of_analysis::create', ['coa' => $coa]);
    }

    public function store(Request $request)
    {
        $this->authorizeAccess();
        if (! $this->canCreate()) {
            abort(403, 'Unauthorized action.');
        }

        $data = $this->validatedData($request);
        $data['report_date'] = $this->normalizeReportDate($data['report_date'] ?? null);
        $data['key_results'] = $this->normalizeKeyResults($request->input('key_results'));
        $data['verification_url'] = null;
        $data['business_id'] = session()->get('user.business_id');
        $data['created_by'] = auth()->id();

        $coa = CertificateOfAnalysis::create($data);

        return redirect()
            ->route('certificate_of_analysis.show', $coa->id)
            ->with('status', ['success' => 1, 'msg' => __('certificate_of_analysis::lang.saved')]);
    }

    public function show($id)
    {
        $this->authorizeAccess();
        if (! $this->canViewAll() && ! $this->canViewOwn()) {
            abort(403, 'Unauthorized action.');
        }

        $coa = $this->findForBusiness($id, 'view');

        return view('certificate_of_analysis::show', compact('coa'));
    }

    public function edit($id)
    {
        $this->authorizeAccess();
        $coa = $this->findForBusiness($id, 'edit');
        if (! $this->canEditRecord($coa)) {
            abort(403, 'Unauthorized action.');
        }

        return view('certificate_of_analysis::edit', compact('coa'));
    }

    public function update(Request $request, $id)
    {
        $this->authorizeAccess();
        $coa = $this->findForBusiness($id, 'edit');
        if (! $this->canEditRecord($coa)) {
            abort(403, 'Unauthorized action.');
        }
        $data = $this->validatedData($request);
        $data['report_date'] = $this->normalizeReportDate($data['report_date'] ?? null);
        $data['key_results'] = $this->normalizeKeyResults($request->input('key_results'));
        $data['verification_url'] = null;
        $coa->update($data);

        return redirect()
            ->route('certificate_of_analysis.show', $coa->id)
            ->with('status', ['success' => 1, 'msg' => __('certificate_of_analysis::lang.updated')]);
    }

    public function destroy($id)
    {
        $this->authorizeAccess();
        $coa = $this->findForBusiness($id, 'delete');
        if (! $this->canDeleteRecord($coa)) {
            abort(403, 'Unauthorized action.');
        }
        $coa->delete();

        return redirect()
            ->route('certificate_of_analysis.index')
            ->with('status', ['success' => 1, 'msg' => __('certificate_of_analysis::lang.deleted')]);
    }

    public function printCertificate($id)
    {
        $this->authorizeAccess();
        if (! $this->canViewAll() && ! $this->canViewOwn()) {
            abort(403, 'Unauthorized action.');
        }

        $coa = $this->findForBusiness($id, 'view');

        return view('certificate_of_analysis::print', ['coa' => $coa, 'for_pdf' => false]);
    }

    public function pdf($id)
    {
        $this->authorizeAccess();
        if (! $this->canViewAll() && ! $this->canViewOwn()) {
            abort(403, 'Unauthorized action.');
        }

        $coa = $this->findForBusiness($id, 'view');

        $pdf = PDF::loadView('certificate_of_analysis::print', ['coa' => $coa, 'for_pdf' => true]);
        $pdf->setPaper('a4', 'portrait');
        $pdf->setOption('isRemoteEnabled', true);

        $safe = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $coa->product_name);

        return $pdf->download('COA_'.$coa->id.'_'.$safe.'.pdf');
    }

    /**
     * Public certificate view for QR verification (Laravel signed URL — no login).
     */
    public function publicPrint($certificate_of_analysis)
    {
        $coa = CertificateOfAnalysis::findOrFail($certificate_of_analysis);

        return view('certificate_of_analysis::print', ['coa' => $coa, 'for_pdf' => false]);
    }

    protected function authorizeAccess(): void
    {
        if (! auth()->check() || ! session()->get('user.business_id')) {
            abort(403, 'Unauthorized action.');
        }

        if (! $this->canViewAll() && ! $this->canViewOwn()) {
            abort(403, 'Unauthorized action.');
        }
    }

    protected function findForBusiness(int $id, string $mode = 'view'): CertificateOfAnalysis
    {
        $business_id = session()->get('user.business_id');

        return $this->applyViewScope(
            CertificateOfAnalysis::where('business_id', $business_id)
        )->findOrFail($id);
    }

    protected function applyViewScope($query)
    {
        if ($this->canViewAll()) {
            return $query;
        }

        return $query->where('created_by', auth()->id());
    }

    protected function canViewAll(): bool
    {
        $direct_permissions = auth()->user()->getDirectPermissions()->pluck('name')->all();

        return auth()->user()->can('superadmin')
            || in_array('certificate_of_analysis.view_all', $direct_permissions, true);
    }

    protected function canViewOwn(): bool
    {
        $direct_permissions = auth()->user()->getDirectPermissions()->pluck('name')->all();

        return auth()->user()->can('superadmin')
            || in_array('certificate_of_analysis.view_own', $direct_permissions, true);
    }

    protected function canCreate(): bool
    {
        $direct_permissions = auth()->user()->getDirectPermissions()->pluck('name')->all();

        return auth()->user()->can('superadmin')
            || in_array('certificate_of_analysis.create', $direct_permissions, true);
    }

    protected function canEditRecord(CertificateOfAnalysis $coa): bool
    {
        if (auth()->user()->can('superadmin')) {
            return true;
        }
        $direct_permissions = auth()->user()->getDirectPermissions()->pluck('name')->all();
        if (in_array('certificate_of_analysis.edit_all', $direct_permissions, true)) {
            return true;
        }

        return in_array('certificate_of_analysis.edit_own', $direct_permissions, true)
            && (int) $coa->created_by === (int) auth()->id();
    }

    protected function canDeleteRecord(CertificateOfAnalysis $coa): bool
    {
        if (auth()->user()->can('superadmin')) {
            return true;
        }
        $direct_permissions = auth()->user()->getDirectPermissions()->pluck('name')->all();
        if (in_array('certificate_of_analysis.delete_all', $direct_permissions, true)) {
            return true;
        }

        return in_array('certificate_of_analysis.delete_own', $direct_permissions, true)
            && (int) $coa->created_by === (int) auth()->id();
    }

    protected function validatedData(Request $request): array
    {
        return $request->validate([
            'company_name' => 'nullable|string|max:255',
            'document_title' => 'nullable|string|max:255',
            'product_name' => 'required|string|max:500',
            'batch_no' => 'nullable|string|max:255',
            'report_no' => 'nullable|string|max:255',
            'report_date' => 'nullable|string',
            'footer_authorized_line' => 'nullable|string|max:500',
        ]);
    }

    protected function normalizeReportDate(?string $date): ?string
    {
        if ($date === null || $date === '') {
            return null;
        }
        try {
            return $this->util->uf_date($date);
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function normalizeKeyResults($rows): array
    {
        if (! is_array($rows)) {
            return [];
        }
        $out = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $out[] = [
                'parameter' => trim((string) ($row['parameter'] ?? '')),
                'specification' => trim((string) ($row['specification'] ?? '')),
                'result' => trim((string) ($row['result'] ?? '')),
            ];
        }

        return array_values($out);
    }
}
