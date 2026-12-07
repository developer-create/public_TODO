<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\JobOpening;
use App\Category;
use App\BusinessLocation;

class JobOpeningController extends Controller
{
    public function index()
    {
        if (! auth()->user()->can('job_opening.view')) {
            abort(403, 'Unauthorized action.');
        }

        $jobOpenings = JobOpening::with(['department', 'candidates'])->latest()->paginate(15);
        return view('admin.job_openings.index', compact('jobOpenings'));
    }

    public function create()
    {
        if (! auth()->user()->can('job_opening.create')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');
        $departments = Category::where('business_id', $business_id)
            ->where('category_type', 'hrm_department')
            ->get();
        $business_locations = BusinessLocation::forDropdown($business_id);
        return view('admin.job_openings.create', compact('departments', 'business_locations'));
    }

    public function store(Request $request)
    {
        if (! auth()->user()->can('job_opening.create')) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'department_id' => 'required|exists:categories,id',
            'no_of_positions' => 'required|integer|min:1',
            'job_type' => 'required|string',
            'experience_required' => 'nullable|string',
            'salary_range' => 'nullable|string',
            'location' => 'nullable|string',
            'skills_required' => 'nullable|string',
            'description' => 'nullable|string',
            'responsibilities' => 'nullable|string',
            'qualification' => 'nullable|string',
            'status' => 'required|string'
        ]);

        $validated['created_by'] = auth()->id() ?? 1; // Fallback if auth is not fully configured

        JobOpening::create($validated);

        return redirect()->route('admin.job_openings.index')->with('success', 'Job Opening created successfully.');
    }

    public function edit(JobOpening $jobOpening)
    {
        if (! auth()->user()->can('job_opening.update')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');
        $departments = Category::where('business_id', $business_id)
            ->where('category_type', 'hrm_department')
            ->get();
        $business_locations = BusinessLocation::forDropdown($business_id);
        return view('admin.job_openings.edit', compact('jobOpening', 'departments', 'business_locations'));
    }

    public function update(Request $request, JobOpening $jobOpening)
    {
        if (! auth()->user()->can('job_opening.update')) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'department_id' => 'required|exists:categories,id',
            'no_of_positions' => 'required|integer|min:1',
            'job_type' => 'required|string',
            'experience_required' => 'nullable|string',
            'salary_range' => 'nullable|string',
            'location' => 'nullable|string',
            'skills_required' => 'nullable|string',
            'description' => 'nullable|string',
            'responsibilities' => 'nullable|string',
            'qualification' => 'nullable|string',
            'status' => 'required|string'
        ]);

        $jobOpening->update($validated);

        return redirect()->route('admin.job_openings.index')->with('success', 'Job Opening updated successfully.');
    }

    public function destroy(JobOpening $jobOpening)
    {
        if (! auth()->user()->can('job_opening.delete')) {
            abort(403, 'Unauthorized action.');
        }

        $jobOpening->delete();
        return redirect()->route('admin.job_openings.index')->with('success', 'Job Opening deleted successfully.');
    }
}
