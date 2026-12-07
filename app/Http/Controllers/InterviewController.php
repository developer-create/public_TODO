<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Interview;
use App\Models\Candidate;
use App\Models\JobOpening;

class InterviewController extends Controller
{
    public function index()
    {
        if (! auth()->user()->can('interview.view')) {
            abort(403, 'Unauthorized action.');
        }

        $interviews = Interview::with(['candidate', 'jobOpening'])->orderBy('interview_date', 'asc')->orderBy('interview_time', 'asc')->paginate(15);
        $candidates = Candidate::where('status', 'Active')->get();
        $jobOpenings = JobOpening::where('status', 'Open')->get();
        
        return view('admin.interviews.index', compact('interviews', 'candidates', 'jobOpenings'));
    }

    public function store(Request $request)
    {
        if (! auth()->user()->can('interview.create')) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'candidate_id' => 'required|exists:candidates,id',
            'job_opening_id' => 'required|exists:job_openings,id',
            'interview_date' => 'required|date',
            'interview_time' => 'required',
            'interview_type' => 'required|string',
            'interview_round' => 'required|string',
            'interviewer_name' => 'nullable|string|max:255',
            'interviewer_email' => 'nullable|email|max:255',
            'meeting_link' => 'nullable|url',
            'location' => 'nullable|string',
            'notes' => 'nullable|string',
            'status' => 'required|string'
        ]);

        $interview = Interview::create($validated);

        $interview->candidate->activityLogs()->create([
            'action' => 'Interview Scheduled',
            'description' => "Interview scheduled for {$validated['interview_date']} ({$validated['interview_round']}).",
            'user_id' => auth()->id() ?? 1
        ]);

        return redirect()->back()->with('success', 'Interview scheduled successfully.');
    }

    public function update(Request $request, Interview $interview)
    {
        if (! auth()->user()->can('interview.update')) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'interview_date' => 'required|date',
            'interview_time' => 'required',
            'interview_type' => 'required|string',
            'interview_round' => 'required|string',
            'interviewer_name' => 'nullable|string|max:255',
            'interviewer_email' => 'nullable|email|max:255',
            'meeting_link' => 'nullable|url',
            'location' => 'nullable|string',
            'notes' => 'nullable|string',
            'status' => 'required|string'
        ]);

        $interview->update($validated);

        return redirect()->back()->with('success', 'Interview updated successfully.');
    }

    public function destroy(Interview $interview)
    {
        if (! auth()->user()->can('interview.delete')) {
            abort(403, 'Unauthorized action.');
        }

        $interview->delete();
        return redirect()->back()->with('success', 'Interview deleted successfully.');
    }
}
