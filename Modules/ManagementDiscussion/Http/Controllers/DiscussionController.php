<?php

namespace Modules\ManagementDiscussion\Http\Controllers;

use App\ProjectChecklist;
use App\ProjectTask;
use App\User;
use Illuminate\Http\Request;
use Modules\ManagementDiscussion\Entities\MdDiscussion;
use Modules\ManagementDiscussion\Entities\MdDiscussionNote;

class DiscussionController extends BaseController
{
    public function index(Request $request)
    {
        $this->authorizeView();
        MdDiscussion::ensureInputColumns();
        $query = MdDiscussion::where('business_id', $this->businessId())
            ->with(['project', 'task', 'participants'])
            ->orderByDesc('discussion_date')
            ->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('project_checklist_id')) {
            $query->where('project_checklist_id', $request->input('project_checklist_id'));
        }
        if ($request->filled('start_date')) {
            $query->whereDate('discussion_date', '>=', substr((string) $request->input('start_date'), 0, 10));
        }
        if ($request->filled('end_date')) {
            $query->whereDate('discussion_date', '<=', substr((string) $request->input('end_date'), 0, 10));
        }

        $rows = $query->paginate(25);
        $projects = $this->getProjectsDropdown();

        return view('management_discussion::discussions.index', compact('rows', 'projects'));
    }

    public function create()
    {
        $this->authorizeCreate();
        MdDiscussion::ensureInputColumns();
        $projects = $this->getProjectsDropdown();
        $users = User::forDropdown($this->businessId(), false);
        $discussion = null;

        return view('management_discussion::discussions.create', compact('projects', 'users', 'discussion'));
    }

    public function store(Request $request)
    {
        $this->authorizeCreate();
        MdDiscussion::ensureInputColumns();
        $data = $this->validated($request);
        $request->validate(['document' => 'nullable|file|max:20480']);
        $data['business_id'] = $this->businessId();
        $data['created_by'] = auth()->id();
        $data['ref_no'] = MdDiscussion::nextRef($this->businessId());
        $data['discussion_date'] = $this->parseDate($data['discussion_date'] ?? now()->toDateString());
        if ($request->hasFile('document')) {
            $doc = $this->storeDiscussionDocument($request->file('document'), $this->businessId());
            $data['document_path'] = $doc['document_path'];
            $data['document_name'] = $doc['document_name'];
        }

        $discussion = MdDiscussion::create($data);
        $discussion->participants()->sync($request->input('participants', []));

        if (! empty($data['minutes'])) {
            MdDiscussionNote::create([
                'md_discussion_id' => $discussion->id,
                'user_id' => auth()->id(),
                'note' => $data['minutes'],
            ]);
        }

        return redirect()
            ->route('management_discussion.discussions.show', $discussion->id)
            ->with('status', ['success' => 1, 'msg' => __('management_discussion::lang.discussion_saved')]);
    }

    public function show($id)
    {
        $this->authorizeView();
        MdDiscussion::ensureInputColumns();
        $discussion = $this->find($id);
        $discussion->load(['project', 'task', 'participants', 'notes.user', 'decisions', 'creator']);

        return view('management_discussion::discussions.show', compact('discussion'));
    }

    public function edit($id)
    {
        $this->authorizeUpdate();
        MdDiscussion::ensureInputColumns();
        $discussion = $this->find($id);
        $projects = $this->getProjectsDropdown();
        $users = User::forDropdown($this->businessId(), false);
        $tasks = ProjectTask::where('project_checklist_id', $discussion->project_checklist_id)
            ->orderBy('task_name')
            ->pluck('task_name', 'id');

        return view('management_discussion::discussions.edit', compact('discussion', 'projects', 'users', 'tasks'));
    }

    public function update(Request $request, $id)
    {
        $this->authorizeUpdate();
        MdDiscussion::ensureInputColumns();
        $discussion = $this->find($id);
        $data = $this->validated($request);
        $request->validate(['document' => 'nullable|file|max:20480']);
        $data['discussion_date'] = $this->parseDate($data['discussion_date'] ?? $discussion->discussion_date);
        if ($request->hasFile('document')) {
            if (! empty($discussion->document_path) && file_exists(public_path($discussion->document_path))) {
                @unlink(public_path($discussion->document_path));
            }
            $doc = $this->storeDiscussionDocument($request->file('document'), $this->businessId());
            $data['document_path'] = $doc['document_path'];
            $data['document_name'] = $doc['document_name'];
        }
        $discussion->update($data);
        $discussion->participants()->sync($request->input('participants', []));

        return redirect()
            ->route('management_discussion.discussions.show', $discussion->id)
            ->with('status', ['success' => 1, 'msg' => __('management_discussion::lang.discussion_updated')]);
    }

    public function destroy($id)
    {
        $this->authorizeDelete();
        $this->find($id)->delete();

        return redirect()
            ->route('management_discussion.discussions.index')
            ->with('status', ['success' => 1, 'msg' => __('management_discussion::lang.discussion_deleted')]);
    }

    public function addNote(Request $request, $id)
    {
        $discussion = $this->find($id);
        $isParticipant = $discussion->participants()->where('users.id', auth()->id())->exists();
        if (! $isParticipant) {
            abort(403, 'Only participants of this discussion can add comments.');
        }
        $request->validate([
            'note' => 'required|string',
            'document' => 'nullable|file|max:20480',
        ]);
        $noteData = [
            'md_discussion_id' => $discussion->id,
            'user_id' => auth()->id(),
            'note' => $request->input('note'),
        ];
        if ($request->hasFile('document')) {
            $doc = $this->storeDiscussionDocument($request->file('document'), $this->businessId());
            $noteData['document_path'] = $doc['document_path'];
            $noteData['document_name'] = $doc['document_name'];
        }
        MdDiscussionNote::create($noteData);

        if ($request->ajax()) {
            return response()->json(['success' => true, 'msg' => __('management_discussion::lang.note_saved')]);
        }

        return redirect()->back()
            ->with('status', ['success' => 1, 'msg' => __('management_discussion::lang.note_saved')]);
    }

    private function storeDiscussionDocument($file, int $businessId): array
    {
        $dir = public_path('uploads/management_discussion/' . $businessId);
        if (! file_exists($dir)) {
            mkdir($dir, 0755, true);
        }
        $originalName = $file->getClientOriginalName();
        $safeName = time() . '_' . preg_replace('/[^A-Za-z0-9_\.-]/', '_', $originalName);
        $file->move($dir, $safeName);

        return [
            'document_path' => 'uploads/management_discussion/' . $businessId . '/' . $safeName,
            'document_name' => $originalName,
        ];
    }

    public function downloadDiscussionDocument($id)
    {
        $this->authorizeView();
        $discussion = $this->find($id);
        if (empty($discussion->document_path)) {
            abort(404, 'Document not found.');
        }
        $fullPath = public_path($discussion->document_path);
        if (! file_exists($fullPath)) {
            abort(404, 'Document file not found.');
        }

        return response()->download($fullPath, $discussion->document_name ?: basename($fullPath));
    }

    public function downloadNoteDocument($noteId)
    {
        $this->authorizeView();
        $note = MdDiscussionNote::findOrFail($noteId);
        $this->find($note->md_discussion_id);
        if (empty($note->document_path)) {
            abort(404, 'Document not found.');
        }
        $fullPath = public_path($note->document_path);
        if (! file_exists($fullPath)) {
            abort(404, 'Document file not found.');
        }

        return response()->download($fullPath, $note->document_name ?: basename($fullPath));
    }

    public function tasksByProject(Request $request)
    {
        $this->authorizeView();
        $projectId = (int) $request->input('project_id');
        $tasks = ProjectTask::where('project_checklist_id', $projectId)
            ->whereHas('project', function ($q) {
                $q->where('business_id', $this->businessId());
            })
            ->orderBy('task_name')
            ->get(['id', 'task_name']);

        return response()->json($tasks);
    }

    protected function find($id): MdDiscussion
    {
        return MdDiscussion::where('business_id', $this->businessId())->findOrFail($id);
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'discussion_date' => 'required',
            'project_checklist_id' => 'required|integer',
            'project_task_id' => 'nullable|integer',
            'subject' => 'required|string|max:255',
            'approver_id' => 'nullable|integer',
            'topic' => 'nullable|string|max:255',
            'team_inputs' => 'nullable|string',
            'management_inputs' => 'nullable|string',
            'minutes' => 'nullable|string',
            'status' => 'required|in:under_discussion,in_progress,completed',
            'participants' => 'nullable|array',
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
