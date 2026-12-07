<?php

namespace Modules\ResearchPaperReview\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Utils\Util;
use Illuminate\Http\Request;
use Modules\ResearchPaperReview\Entities\ResearchPaperReview;

class ResearchPaperReviewController extends Controller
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
        $reviews = $this->applyViewScope(
            ResearchPaperReview::where('business_id', $business_id)
        )
            ->orderByDesc('review_date')
            ->orderByDesc('id')
            ->paginate(25);

        return view('research_paper_review::index', compact('reviews'));
    }

    public function create()
    {
        $this->authorizeAccess();
        if (! $this->canCreate()) {
            abort(403, 'Unauthorized action.');
        }

        $years = $this->yearDropdown();

        return view('research_paper_review::create', compact('years'));
    }

    public function store(Request $request)
    {
        $this->authorizeAccess();
        if (! $this->canCreate()) {
            abort(403, 'Unauthorized action.');
        }

        $data = $this->validatedData($request);
        $data['review_date'] = $this->normalizeReviewDate($data['review_date'] ?? null);
        $data['business_id'] = session()->get('user.business_id');
        $data['created_by'] = auth()->id();

        ResearchPaperReview::create($data);

        return redirect()
            ->route('research_paper_review.index')
            ->with('status', ['success' => 1, 'msg' => __('research_paper_review::lang.saved')]);
    }

    public function show($id)
    {
        $this->authorizeAccess();
        if (! $this->canViewAll() && ! $this->canViewOwn()) {
            abort(403, 'Unauthorized action.');
        }

        $review = $this->findForBusiness($id, 'view');

        return view('research_paper_review::show', compact('review'));
    }

    public function downloadPdf($id)
    {
        $this->authorizeAccess();
        if (! $this->canViewAll() && ! $this->canViewOwn()) {
            abort(403, 'Unauthorized action.');
        }

        $review = $this->findForBusiness($id, 'view');
        $html = view('research_paper_review::download_pdf', compact('review'))->render();

        $mpdf = $this->getMpdf();
        $mpdf->WriteHTML($html);

        $paper_slug = preg_replace('/[^a-zA-Z0-9_-]+/', '_', trim((string) ($review->paper_title ?? 'research_paper_review')));
        $filename = 'research_paper_review_'.$paper_slug.'_'.$review->id.'.pdf';

        return $mpdf->Output($filename, 'D');
    }

    public function edit($id)
    {
        $this->authorizeAccess();
        $review = $this->findForBusiness($id, 'edit');
        if (! $this->canEditRecord($review)) {
            abort(403, 'Unauthorized action.');
        }
        $years = $this->yearDropdown();

        return view('research_paper_review::edit', compact('review', 'years'));
    }

    public function update(Request $request, $id)
    {
        $this->authorizeAccess();

        $review = $this->findForBusiness($id, 'edit');
        if (! $this->canEditRecord($review)) {
            abort(403, 'Unauthorized action.');
        }
        $data = $this->validatedData($request);
        $data['review_date'] = $this->normalizeReviewDate($data['review_date'] ?? null);
        $review->update($data);

        return redirect()
            ->route('research_paper_review.index')
            ->with('status', ['success' => 1, 'msg' => __('research_paper_review::lang.updated')]);
    }

    public function destroy($id)
    {
        $this->authorizeAccess();

        $review = $this->findForBusiness($id, 'delete');
        if (! $this->canDeleteRecord($review)) {
            abort(403, 'Unauthorized action.');
        }
        $review->delete();

        return redirect()
            ->route('research_paper_review.index')
            ->with('status', ['success' => 1, 'msg' => __('research_paper_review::lang.deleted')]);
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

    protected function findForBusiness(int $id, string $mode = 'view'): ResearchPaperReview
    {
        $business_id = session()->get('user.business_id');

        return $this->applyViewScope(
            ResearchPaperReview::where('business_id', $business_id)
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
            || in_array('research_paper_review.view_all', $direct_permissions, true);
    }

    protected function canViewOwn(): bool
    {
        $direct_permissions = auth()->user()->getDirectPermissions()->pluck('name')->all();

        return auth()->user()->can('superadmin')
            || in_array('research_paper_review.view_own', $direct_permissions, true);
    }

    protected function canCreate(): bool
    {
        $direct_permissions = auth()->user()->getDirectPermissions()->pluck('name')->all();

        return auth()->user()->can('superadmin')
            || in_array('research_paper_review.create', $direct_permissions, true);
    }

    protected function canEditRecord(ResearchPaperReview $review): bool
    {
        if (auth()->user()->can('superadmin')) {
            return true;
        }
        $direct_permissions = auth()->user()->getDirectPermissions()->pluck('name')->all();
        if (in_array('research_paper_review.edit_all', $direct_permissions, true)) {
            return true;
        }

        return in_array('research_paper_review.edit_own', $direct_permissions, true)
            && (int) $review->created_by === (int) auth()->id();
    }

    protected function canDeleteRecord(ResearchPaperReview $review): bool
    {
        if (auth()->user()->can('superadmin')) {
            return true;
        }
        $direct_permissions = auth()->user()->getDirectPermissions()->pluck('name')->all();
        if (in_array('research_paper_review.delete_all', $direct_permissions, true)) {
            return true;
        }

        return in_array('research_paper_review.delete_own', $direct_permissions, true)
            && (int) $review->created_by === (int) auth()->id();
    }

    protected function validatedData(Request $request): array
    {
        return $request->validate([
            'paper_title' => 'required|string|max:500',
            'authors' => 'nullable|string|max:500',
            'journal_or_conference' => 'nullable|string|max:500',
            'year' => 'nullable|integer|min:1950|max:2100',
            'reviewer_name' => 'nullable|string|max:255',
            'review_date' => 'nullable|date',
            'abstract_summary' => 'nullable|string',
            'introduction_review' => 'nullable|string',
            'literature_review_analysis' => 'nullable|string',
            'methodology_review' => 'nullable|string',
            'results_findings' => 'nullable|string',
            'discussion_analysis' => 'nullable|string',
            'strengths' => 'nullable|string',
            'weaknesses_limitations' => 'nullable|string',
            'conclusion_review' => 'nullable|string',
            'final_evaluation' => 'nullable|string',
            'key_takeaways' => 'nullable|string',
        ]);
    }

    protected function yearDropdown(): array
    {
        $current = (int) date('Y');
        $years = [];
        for ($y = $current + 1; $y >= 1950; $y--) {
            $years[$y] = (string) $y;
        }

        return $years;
    }

    protected function normalizeReviewDate(?string $date): ?string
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
}
