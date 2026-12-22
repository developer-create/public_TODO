<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\JobOpening;
use App\Category;
use App\Models\Candidate;
use App\Models\RecruitmentStage;
use Illuminate\Support\Facades\Storage;

class PublicCareerController extends Controller
{
    public function index(Request $request)
    {
        $query = JobOpening::where('status', 'Open')->with('department');

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        if ($request->filled('job_type')) {
            $query->where('job_type', $request->job_type);
        }

        if ($request->filled('location')) {
            $query->where('location', 'like', '%' . $request->location . '%');
        }

        $jobOpenings = $query->latest()->paginate(10);
        $departments = Category::where('category_type', 'hrm_department')->get();

        return view('career.index', compact('jobOpenings', 'departments'));
    }

    public function show($id)
    {
        $jobOpening = JobOpening::with('department')->findOrFail($id);
        return view('career.show', compact('jobOpening'));
    }

    public function apply($id)
    {
        $jobOpening = JobOpening::findOrFail($id);
        return view('career.apply', compact('jobOpening'));
    }

    public function store(Request $request, $id)
    {
        $jobOpening = JobOpening::findOrFail($id);

        $validatedData = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'mobile' => 'required|string|max:20',
            'current_location' => 'nullable|string',
            'total_experience' => 'nullable|integer|min:0',
            'current_company' => 'nullable|string',
            'current_salary' => 'nullable|string',
            'expected_salary' => 'nullable|string',
            'notice_period' => 'nullable|string',
            'skills' => 'nullable|string',
            'linkedin_url' => 'nullable|url',
            'portfolio_url' => 'nullable|url',
            'cover_letter' => 'nullable|string',
            'resume' => 'required|mimes:pdf,doc,docx|max:5120',
        ]);

        $resumePath = null;
        if ($request->hasFile('resume')) {
            $file = $request->file('resume');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            
            $destinationPath = public_path('uploads/resumes');
            if (isset($_SERVER['DOCUMENT_ROOT'])) {
                $checkinPath = $_SERVER['DOCUMENT_ROOT'] . '/checkin/uploads/resumes';
                if (file_exists($_SERVER['DOCUMENT_ROOT'] . '/checkin')) {
                    if (!file_exists($_SERVER['DOCUMENT_ROOT'] . '/checkin/uploads')) {
                        @mkdir($_SERVER['DOCUMENT_ROOT'] . '/checkin/uploads', 0755, true);
                    }
                    if (!file_exists($checkinPath)) {
                        @mkdir($checkinPath, 0755, true);
                    }
                    $destinationPath = $checkinPath;
                }
            }
            
            $file->move($destinationPath, $filename);
            $resumePath = 'uploads/resumes/' . $filename;
        }

        $appliedStage = RecruitmentStage::where('name', 'Applied')->first();

        $candidate = Candidate::create([
            'job_opening_id' => $jobOpening->id,
            'first_name' => $validatedData['first_name'],
            'last_name' => $validatedData['last_name'],
            'email' => $validatedData['email'],
            'mobile' => $validatedData['mobile'],
            'current_location' => $validatedData['current_location'] ?? null,
            'total_experience' => $validatedData['total_experience'] ?? null,
            'current_company' => $validatedData['current_company'] ?? null,
            'current_salary' => $validatedData['current_salary'] ?? null,
            'expected_salary' => $validatedData['expected_salary'] ?? null,
            'notice_period' => $validatedData['notice_period'] ?? null,
            'skills' => $validatedData['skills'] ?? null,
            'linkedin_url' => $validatedData['linkedin_url'] ?? null,
            'portfolio_url' => $validatedData['portfolio_url'] ?? null,
            'cover_letter' => $validatedData['cover_letter'] ?? null,
            'resume_path' => $resumePath,
            'current_stage_id' => $appliedStage ? $appliedStage->id : null,
            'sheet_extra_data' => ['source' => 'Website'],
            'status' => 'Active',
        ]);

        if ($appliedStage) {
            $candidate->stageHistories()->create([
                'from_stage_id' => null,
                'to_stage_id' => $appliedStage->id,
                'notes' => 'Candidate applied through public career page.',
                'moved_by' => null,
            ]);
        }

        $candidate->activityLogs()->create([
            'action' => 'Application Submitted',
            'description' => 'Candidate submitted job application via career page.',
            'user_id' => null
        ]);

        return redirect()->route('career.index')->with('success', 'Thank you for applying! We have received your application and will get back to you soon.');
    }
}
