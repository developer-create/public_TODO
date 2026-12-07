@extends('layouts.app')
@section('title', 'Edit Job Opening')

@section('content')
<section class="content-header">
    <h1>Edit Job Opening
        <a href="{{ route('admin.job_openings.index') }}" class="btn btn-default pull-right"><i class="fa fa-arrow-left"></i> Back</a>
    </h1>
</section>

<section class="content">
    <div class="box box-primary">
        <form action="{{ route('admin.job_openings.update', $jobOpening->id) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="box-body">
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul>
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Job Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" value="{{ old('title', $jobOpening->title) }}" required>
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Department <span class="text-danger">*</span></label>
                        <select name="department_id" class="form-control select2" style="width: 100%;" required>
                            <option value="">Select Department</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" {{ old('department_id', $jobOpening->department_id) == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>No. of Positions <span class="text-danger">*</span></label>
                        <input type="number" name="no_of_positions" class="form-control" value="{{ old('no_of_positions', $jobOpening->no_of_positions) }}" min="1" required>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Job Type <span class="text-danger">*</span></label>
                        <select name="job_type" class="form-control" required>
                            <option value="Full-time" {{ old('job_type', $jobOpening->job_type) == 'Full-time' ? 'selected' : '' }}>Full-time</option>
                            <option value="Part-time" {{ old('job_type', $jobOpening->job_type) == 'Part-time' ? 'selected' : '' }}>Part-time</option>
                            <option value="Contract" {{ old('job_type', $jobOpening->job_type) == 'Contract' ? 'selected' : '' }}>Contract</option>
                            <option value="Internship" {{ old('job_type', $jobOpening->job_type) == 'Internship' ? 'selected' : '' }}>Internship</option>
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-control" required>
                            <option value="Open" {{ old('status', $jobOpening->status) == 'Open' ? 'selected' : '' }}>Open</option>
                            <option value="Closed" {{ old('status', $jobOpening->status) == 'Closed' ? 'selected' : '' }}>Closed</option>
                            <option value="On Hold" {{ old('status', $jobOpening->status) == 'On Hold' ? 'selected' : '' }}>On Hold</option>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>Experience Required</label>
                        <input type="text" name="experience_required" class="form-control" value="{{ old('experience_required', $jobOpening->experience_required) }}" placeholder="e.g. 2-4 Years">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Salary Range</label>
                        <input type="text" name="salary_range" class="form-control" value="{{ old('salary_range', $jobOpening->salary_range) }}" placeholder="e.g. 50k - 80k">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Location</label>
                        <select name="location" class="form-control select2">
                            <option value="">Select Location</option>
                            @foreach($business_locations as $loc_id => $loc_name)
                                <option value="{{ $loc_name }}" {{ old('location', $jobOpening->location) == $loc_name ? 'selected' : '' }}>{{ $loc_name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Skills Required</label>
                    <input type="text" name="skills_required" class="form-control" value="{{ old('skills_required', $jobOpening->skills_required) }}" placeholder="Comma separated">
                </div>

                <div class="form-group">
                    <label>Qualification</label>
                    <input type="text" name="qualification" class="form-control" value="{{ old('qualification', $jobOpening->qualification) }}">
                </div>

                <div class="form-group">
                    <label>Job Description</label>
                    <textarea name="description" class="form-control" rows="4">{{ old('description', $jobOpening->description) }}</textarea>
                </div>

                <div class="form-group">
                    <label>Responsibilities</label>
                    <textarea name="responsibilities" class="form-control" rows="4">{{ old('responsibilities', $jobOpening->responsibilities) }}</textarea>
                </div>

            </div>
            <div class="box-footer">
                <button type="submit" class="btn btn-primary">Update Job Opening</button>
            </div>
        </form>
    </div>
</section>
@endsection
