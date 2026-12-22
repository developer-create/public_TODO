@extends('layouts.app')
@section('title', 'Edit Candidate')

@section('content')
<section class="content-header">
    <h1>Edit Candidate</h1>
</section>

<section class="content">
    <div class="box box-primary">
        <div class="box-header with-border">
            <h3 class="box-title">Candidate Information</h3>
        </div>
        <form action="{{ route('admin.candidates.update', $candidate->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="box-body">
                @php
                    $extra = is_array($candidate->sheet_extra_data) ? $candidate->sheet_extra_data : [];
                    $parseInputDate = function ($val) {
                        if (empty($val)) return '';
                        try {
                            foreach (['d-m-Y', 'd/m/Y', 'Y-m-d'] as $fmt) {
                                try {
                                    $d = \Carbon\Carbon::createFromFormat($fmt, trim((string)$val));
                                    if ($d) return $d->format('Y-m-d');
                                } catch (\Throwable $e) {}
                            }
                            return \Carbon\Carbon::parse($val)->format('Y-m-d');
                        } catch (\Throwable $e) {
                            return '';
                        }
                    };
                    $currentSheetTarget = ($candidate->sheet_config_id ?: 1) . '|' . ($candidate->sheet_name ?: 'Akalp-Recruitment Tracker');
                @endphp

                <div class="row">
                    <div class="col-md-4 form-group">
                        <label for="sheet_target">Google Drive Tracker &amp; Sheet Tab</label>
                        <select name="sheet_target" id="sheet_target" class="form-control">
                            @foreach(($sheetTabs ?? []) as $t)
                                @php $optVal = $t['config_id'] . '|' . $t['name']; @endphp
                                <option value="{{ $optVal }}" {{ $currentSheetTarget === $optVal ? 'selected' : '' }}>
                                    {{ $t['tracker_label'] }} — {{ $t['display_name'] ?? $t['name'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="sheet_department">Department</label>
                        <input type="text" name="sheet_department" id="sheet_department" class="form-control" value="{{ old('sheet_department', $candidate->sheet_department) }}" placeholder="e.g. IT, Political, Management">
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="sheet_source">Source</label>
                        <input type="text" name="sheet_source" id="sheet_source" list="recruitment_source_list" class="form-control" value="{{ old('sheet_source', $candidate->display_source) }}" placeholder="Indeed, Naukri, LinkedIn...">
                        <datalist id="recruitment_source_list">
                            <option value="Indeed">
                            <option value="Naukri">
                            <option value="LinkedIn">
                            <option value="Employee Network">
                            <option value="Referral">
                            <option value="Direct">
                            <option value="Website">
                        </datalist>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-3 form-group">
                        <label for="sheet_manager">Manager / Hiring Mgr.</label>
                        <input type="text" name="sheet_manager" id="sheet_manager" class="form-control" value="{{ old('sheet_manager', $extra['manager'] ?? '') }}">
                    </div>
                    <div class="col-md-3 form-group">
                        <label for="sheet_recruiter">Recruiter</label>
                        <input type="text" name="sheet_recruiter" id="sheet_recruiter" class="form-control" value="{{ old('sheet_recruiter', $extra['recruiter'] ?? '') }}">
                    </div>
                    <div class="col-md-3 form-group">
                        <label for="sheet_communication">Communication</label>
                        <input type="text" name="sheet_communication" id="sheet_communication" class="form-control" value="{{ old('sheet_communication', $extra['communication'] ?? '') }}">
                    </div>
                    <div class="col-md-3 form-group">
                        <label for="sheet_comment">Comment</label>
                        <input type="text" name="sheet_comment" id="sheet_comment" class="form-control" value="{{ old('sheet_comment', $extra['comment'] ?? '') }}">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-3 form-group">
                        <label for="sheet_open_date">Open Date</label>
                        <input type="date" name="sheet_open_date" id="sheet_open_date" class="form-control" value="{{ old('sheet_open_date', $parseInputDate($extra['open_date'] ?? '')) }}">
                    </div>
                    <div class="col-md-3 form-group">
                        <label for="applied_date">Calling / Applied Date</label>
                        <input type="date" name="applied_date" id="applied_date" class="form-control" value="{{ old('applied_date', $candidate->applied_date ? $candidate->applied_date->format('Y-m-d') : '') }}">
                    </div>
                    <div class="col-md-2 form-group">
                        <label for="sheet_interview_date">Interview Date</label>
                        <input type="date" name="sheet_interview_date" id="sheet_interview_date" class="form-control" value="{{ old('sheet_interview_date', $parseInputDate($extra['interview_date'] ?? '')) }}">
                    </div>
                    <div class="col-md-2 form-group">
                        <label for="offer_date">Offer Date</label>
                        <input type="date" name="offer_date" id="offer_date" class="form-control" value="{{ old('offer_date', $candidate->offer_date ? $candidate->offer_date->format('Y-m-d') : '') }}">
                    </div>
                    <div class="col-md-2 form-group">
                        <label for="joining_date">Joining Date</label>
                        <input type="date" name="joining_date" id="joining_date" class="form-control" value="{{ old('joining_date', $candidate->joining_date ? $candidate->joining_date->format('Y-m-d') : '') }}">
                    </div>
                </div>

                <hr>

                <div class="row">
                    <!-- First Name -->
                    <div class="col-md-4 form-group">
                        <label for="first_name">First Name <span class="text-danger">*</span></label>
                        <input type="text" name="first_name" id="first_name" class="form-control" value="{{ old('first_name', $candidate->first_name) }}" required placeholder="Enter First Name">
                    </div>
                    <!-- Last Name -->
                    <div class="col-md-4 form-group">
                        <label for="last_name">Last Name <span class="text-danger">*</span></label>
                        <input type="text" name="last_name" id="last_name" class="form-control" value="{{ old('last_name', $candidate->last_name) }}" required placeholder="Enter Last Name">
                    </div>
                    <!-- Email -->
                    <div class="col-md-4 form-group">
                        <label for="email">Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" id="email" class="form-control" value="{{ old('email', $candidate->email) }}" required placeholder="Enter Email">
                    </div>
                </div>

                <div class="row">
                    <!-- Mobile -->
                    <div class="col-md-4 form-group">
                        <label for="mobile">Mobile <span class="text-danger">*</span></label>
                        <input type="text" name="mobile" id="mobile" class="form-control" value="{{ old('mobile', $candidate->mobile) }}" required placeholder="Enter Mobile Number">
                    </div>
                    <!-- Job Opening -->
                    <div class="col-md-4 form-group">
                        <label for="job_opening_id">Job Opening <span class="text-danger">*</span></label>
                        <select name="job_opening_id" id="job_opening_id" class="form-control select2" required>
                            <option value="">Select Job Opening</option>
                            @foreach($jobOpenings as $job)
                                <option value="{{ $job->id }}" {{ old('job_opening_id', $candidate->job_opening_id) == $job->id ? 'selected' : '' }}>{{ $job->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <!-- Location -->
                    <div class="col-md-4 form-group">
                        <label for="current_location">Current Location</label>
                        <select name="current_location" id="current_location" class="form-control select2">
                            <option value="">Select Location</option>
                            @foreach($business_locations as $loc_id => $loc_name)
                                <option value="{{ $loc_name }}" {{ old('current_location', $candidate->current_location) == $loc_name ? 'selected' : '' }}>{{ $loc_name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="row">
                    <!-- Experience -->
                    <div class="col-md-4 form-group">
                        <label for="total_experience">Total Experience</label>
                        <input type="text" name="total_experience" id="total_experience" class="form-control" value="{{ old('total_experience', $candidate->total_experience) }}" placeholder="e.g. 3 Yrs or 3">
                    </div>
                    <!-- Current Company -->
                    <div class="col-md-4 form-group">
                        <label for="current_company">Current Company</label>
                        <input type="text" name="current_company" id="current_company" class="form-control" value="{{ old('current_company', $candidate->current_company) }}" placeholder="Company Name">
                    </div>
                    <!-- Current Salary -->
                    <div class="col-md-4 form-group">
                        <label for="current_salary">Current Salary</label>
                        <input type="text" name="current_salary" id="current_salary" class="form-control" value="{{ old('current_salary', $candidate->current_salary) }}" placeholder="e.g. 50k">
                    </div>
                </div>

                <div class="row">
                    <!-- Expected Salary -->
                    <div class="col-md-4 form-group">
                        <label for="expected_salary">Expected Salary</label>
                        <input type="text" name="expected_salary" id="expected_salary" class="form-control" value="{{ old('expected_salary', $candidate->expected_salary) }}" placeholder="e.g. 70k">
                    </div>
                    <!-- Notice Period -->
                    <div class="col-md-4 form-group">
                        <label for="notice_period">Notice Period</label>
                        <input type="text" name="notice_period" id="notice_period" class="form-control" value="{{ old('notice_period', $candidate->notice_period) }}" placeholder="e.g. 1 Month">
                    </div>
                    <!-- Skills -->
                    <div class="col-md-4 form-group">
                        <label for="skills">Skills</label>
                        <input type="text" name="skills" id="skills" class="form-control" value="{{ old('skills', $candidate->skills) }}" placeholder="Comma separated">
                    </div>
                </div>

                <div class="row">
                    <!-- LinkedIn URL -->
                    <div class="col-md-4 form-group">
                        <label for="linkedin_url">LinkedIn Profile</label>
                        <input type="url" name="linkedin_url" id="linkedin_url" class="form-control" value="{{ old('linkedin_url', $candidate->linkedin_url) }}" placeholder="https://linkedin.com/in/...">
                    </div>
                    <!-- Portfolio URL -->
                    <div class="col-md-4 form-group">
                        <label for="portfolio_url">Portfolio/Website</label>
                        <input type="url" name="portfolio_url" id="portfolio_url" class="form-control" value="{{ old('portfolio_url', $candidate->portfolio_url) }}" placeholder="https://github.com/...">
                    </div>
                </div>

                <div class="row">
                    <!-- Cover Letter -->
                    <div class="col-md-12 form-group">
                        <label for="cover_letter">Cover Letter / Note</label>
                        <textarea name="cover_letter" id="cover_letter" rows="3" class="form-control" placeholder="Brief note...">{{ old('cover_letter', $candidate->cover_letter) }}</textarea>
                    </div>
                </div>

                <div class="row">
                    <!-- Resume File -->
                    <div class="col-md-6 form-group">
                        <label for="resume">Update Resume (Optional - PDF, DOC, DOCX)</label>
                        <input type="file" name="resume" id="resume" class="form-control" accept=".pdf,.doc,.docx">
                        @if($candidate->resume_path)
                            <small class="text-muted"><a href="{{ asset($candidate->resume_path) }}" target="_blank">View Current Resume</a></small>
                        @endif
                    </div>
                </div>
            </div>
            
            <div class="box-footer">
                <button type="submit" class="btn btn-primary">Update Candidate</button>
                <a href="{{ route('admin.candidates.index') }}" class="btn btn-default">Cancel</a>
            </div>
        </form>
    </div>
</section>
@stop

@section('javascript')
<script>
    $(document).ready(function() {
        $('.select2').select2();
    });
</script>
@endsection
