<?php

namespace Modules\ManagementDiscussion\Http\Controllers;

use App\ProjectChecklist;
use App\ProjectTask;
use App\User;
use Illuminate\Http\Request;
use Modules\ManagementDiscussion\Entities\MdDecision;
use Modules\ManagementDiscussion\Entities\MdDiscussion;

class DecisionController extends BaseController
{
    public function index(Request $request)
    {
        $this->authorizeView();
        $query = MdDecision::where('business_id', $this->businessId())
            ->with(['project', 'task', 'approver', 'discussion'])
            ->orderByDesc('decision_date')
            ->orderByDesc('id');

        if ($request->filled('status')) {
            if ($request->input('status') === 'pending') {
                $query->whereIn('status', ['pending', 'under_discussion']);
            } elseif ($request->input('status') === 'approval') {
                $query->where('status', 'pending');
            } else {
                $query->where('status', $request->input('status'));
            }
        }
        if ($request->filled('start_date')) {
            $query->whereDate('decision_date', '>=', substr((string) $request->input('start_date'), 0, 10));
        }
        if ($request->filled('end_date')) {
            $query->whereDate('decision_date', '<=', substr((string) $request->input('end_date'), 0, 10));
        }

        $rows = $query->paginate(25);
        $canApprove = $this->canApprove();

        return view('management_discussion::decisions.index', compact('rows', 'canApprove'));
    }

    public function create(Request $request)
    {
        $this->authorizeCreate();
        $projects = $this->getProjectsDropdown();
        $users = User::forDropdown($this->businessId(), false);
        $discussionList = MdDiscussion::where('business_id', $this->businessId())
            ->orderByDesc('id')
            ->get(['id', 'ref_no', 'subject']);
        $decision = null;
        $selectedDiscussion = $request->input('discussion_id');

        return view('management_discussion::decisions.create', compact(
            'projects', 'users', 'discussionList', 'decision', 'selectedDiscussion'
        ));
    }

    public function store(Request $request)
    {
        $this->authorizeCreate();
        $data = $this->validated($request);
        $data['business_id'] = $this->businessId();
        $data['created_by'] = auth()->id();
        $data['ref_no'] = MdDecision::nextRef($this->businessId());
        $data['decision_date'] = $this->parseDate($data['decision_date'] ?? now()->toDateString());
        $data['due_date'] = ! empty($data['due_date']) ? $this->parseDate($data['due_date']) : null;
        $decision = MdDecision::create($data);

        return redirect()
            ->route('management_discussion.decisions.show', $decision->id)
            ->with('status', ['success' => 1, 'msg' => __('management_discussion::lang.decision_saved')]);
    }

    public function show($id)
    {
        $this->authorizeView();
        $decision = $this->find($id);
        $decision->load(['project', 'task', 'discussion', 'approver', 'creator']);
        $canApprove = $this->canApprove();

        return view('management_discussion::decisions.show', compact('decision', 'canApprove'));
    }

    public function edit($id)
    {
        $this->authorizeUpdate();
        $decision = $this->find($id);
        $projects = $this->getProjectsDropdown();
        $users = User::forDropdown($this->businessId(), false);
        $discussionList = MdDiscussion::where('business_id', $this->businessId())
            ->orderByDesc('id')
            ->get(['id', 'ref_no', 'subject']);
        $tasks = ProjectTask::where('project_checklist_id', $decision->project_checklist_id)
            ->orderBy('task_name')
            ->pluck('task_name', 'id');
        $selectedDiscussion = $decision->md_discussion_id;

        return view('management_discussion::decisions.edit', compact(
            'decision', 'projects', 'users', 'discussionList', 'tasks', 'selectedDiscussion'
        ));
    }

    public function update(Request $request, $id)
    {
        $this->authorizeUpdate();
        $decision = $this->find($id);
        $data = $this->validated($request);
        $data['decision_date'] = $this->parseDate($data['decision_date'] ?? $decision->decision_date);
        $data['due_date'] = ! empty($data['due_date']) ? $this->parseDate($data['due_date']) : null;
        $decision->update($data);

        return redirect()
            ->route('management_discussion.decisions.show', $decision->id)
            ->with('status', ['success' => 1, 'msg' => __('management_discussion::lang.decision_updated')]);
    }

    public function destroy($id)
    {
        $this->authorizeDelete();
        $this->find($id)->delete();

        return redirect()
            ->route('management_discussion.decisions.index')
            ->with('status', ['success' => 1, 'msg' => __('management_discussion::lang.decision_deleted')]);
    }

    public function approve(Request $request, $id)
    {
        if (! $this->canApprove()) {
            abort(403, 'Unauthorized action.');
        }
        $decision = $this->find($id);
        $action = $request->input('action', 'approved');
        if (! in_array($action, ['approved', 'rejected', 'action_assigned', 'closed'], true)) {
            $action = 'approved';
        }
        $decision->update([
            'status' => $action,
            'approved_by' => auth()->id(),
            'approval_note' => $request->input('approval_note'),
        ]);

        return redirect()
            ->route('management_discussion.decisions.show', $decision->id)
            ->with('status', ['success' => 1, 'msg' => __('management_discussion::lang.decision_status_updated')]);
    }

    protected function find($id): MdDecision
    {
        return MdDecision::where('business_id', $this->businessId())->findOrFail($id);
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'decision_date' => 'required',
            'project_checklist_id' => 'required|integer',
            'project_task_id' => 'nullable|integer',
            'md_discussion_id' => 'nullable|integer',
            'subject' => 'required|string|max:255',
            'recommendation' => 'nullable|string',
            'budget' => 'nullable|numeric',
            'approved_by' => 'nullable|integer',
            'due_date' => 'nullable',
            'status' => 'required|in:pending,under_discussion,approved,rejected,action_assigned,closed',
        ]);
    }

    protected function parseDate($value): string
    {
        if ($value instanceof \Carbon\Carbon) {
            return $value->toDateString();
        }
        try {
            return \Carbon\Carbon::createFromFormat(session('business.date_format', 'd-m-Y'), $value)->toDateString();
        } catch (\Throwable $e) {
            return \Carbon\Carbon::parse($value)->toDateString();
        }
    }

    protected function getProjectsDropdown()
    {
        if (method_exists(ProjectChecklist::class, 'forDropdown')) {
            return ProjectChecklist::forDropdown($this->businessId());
        }

        return ProjectChecklist::where('business_id', $this->businessId())
            ->orderBy('project_name', 'asc')
            ->pluck('project_name', 'id');
    }
}
