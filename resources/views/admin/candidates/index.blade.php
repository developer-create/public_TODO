@extends('layouts.app')
@section('title', 'Candidates List')

@section('content')
<section class="content-header">
    <h1>All Candidates
        @can('candidate.create')
        <a href="{{ route('admin.candidates.import', array_filter(['sheet_config_id' => $activeConfigId ?? null, 'sheet_name' => $activeSheet ?? null])) }}" class="btn btn-warning pull-right" style="margin-left: 10px;">
            <i class="fa fa-cloud-upload-alt"></i> Bulk Upload Candidates
        </a>
        <button type="button" class="btn btn-success pull-right" data-toggle="modal" data-target="#addCandidateModal" style="margin-left: 10px;">
            <i class="fa fa-plus"></i> Add Candidate
        </button>
        @endcan
        <a href="{{ route('admin.candidates.pipeline') }}" class="btn btn-primary pull-right"><i class="fa fa-columns"></i> View Pipeline Board</a>
    </h1>
</section>

<section class="content">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fa fa-check-circle"></i> {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fa fa-exclamation-triangle"></i> {{ session('error') }}
        </div>
    @endif

    <!-- Google Drive Recruitment Trackers Sync Strip (All 3 Workbooks) -->
    @if(!empty($sheetSyncConfigs) && count($sheetSyncConfigs) > 0)
    <div class="box box-info" style="margin-bottom: 14px;">
        <div class="box-body" style="padding:10px 14px;">
            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:8px;">
                <strong style="font-size:13px;">
                    <i class="fa fa-table text-success"></i> Synced Google Drive Recruitment Trackers ({{ count($sheetSyncConfigs) }})
                </strong>
                @can('candidate.create')
                    <button type="button" class="btn btn-xs btn-primary" data-toggle="modal" data-target="#googleSheetSyncModal">
                        <i class="fa fa-cog"></i> Sync Settings / Apps Script
                    </button>
                @endcan
            </div>
            <div class="row" style="margin:0 -6px;">
                @foreach($sheetSyncConfigs as $cfg)
                <div class="col-md-4 col-sm-12" style="padding:0 6px;margin-bottom:6px;">
                    <div style="border:1px solid rgba(148,163,184,0.28);border-radius:6px;padding:8px 10px;display:flex;flex-direction:column;gap:4px;">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;">
                            <a href="{{ $cfg->spreadsheet_url }}" target="_blank" style="font-weight:700;font-size:12px;text-decoration:underline;">
                                <i class="fa fa-external-link"></i> {{ $cfg->short_label }}
                            </a>
                            @if(!empty($cfg->webapp_url))
                                <span class="label label-success" style="font-size:10px;">Live 2-Way</span>
                            @else
                                <span class="label label-warning" style="font-size:10px;">Snapshot Synced</span>
                            @endif
                        </div>
                        <small style="font-size:11px;opacity:0.82;">
                            @if(!empty($cfg->last_synced_at))
                                Synced {{ \Carbon\Carbon::parse($cfg->last_synced_at)->format('d M, h:i A') }}
                                @if(!empty($cfg->last_sync_summary))
                                    &bull; {{ $cfg->last_sync_summary }}
                                @endif
                            @else
                                Not synced yet
                            @endif
                        </small>
                        @if(!empty($cfg->webapp_url))
                        <div>
                            <form action="{{ route('admin.recruitment.sheet_sync.pull') }}" method="POST" style="display:inline;">
                                @csrf
                                <input type="hidden" name="config_id" value="{{ $cfg->id }}">
                                <button type="submit" class="btn btn-xs btn-success" onclick="this.disabled=true;this.innerHTML='<i class=\'fa fa-spinner fa-spin\'></i> Syncing...';this.form.submit();">
                                    <i class="fa fa-refresh"></i> Sync Now
                                </button>
                            </form>
                        </div>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    <!-- Department / Google Sheet Tabs across All Trackers -->
    @if(!empty($sheetTabs) && count($sheetTabs) > 0)
    <div style="margin-bottom: 14px;">
        <ul class="nav nav-tabs" style="border-bottom: 1px solid rgba(148,163,184,0.3);display:flex;flex-wrap:wrap;">
            <li class="{{ (empty($activeSheet) && empty($activeConfigId)) ? 'active' : '' }}">
                <a href="{{ route('admin.candidates.index', request()->except(['sheet_name', 'sheet_config_id', 'page'])) }}">
                    <i class="fa fa-layer-group"></i> All Trackers
                    <span class="badge" style="margin-left:4px;">{{ number_format($totalAllCandidates ?? 0) }}</span>
                </a>
            </li>
            @foreach($sheetTabs as $tab)
            @php
                $isActiveTab = (($activeSheet ?? '') === $tab['name']) && ((int)($activeConfigId ?? 0) === (int)$tab['config_id']);
            @endphp
            <li class="{{ $isActiveTab ? 'active' : '' }}">
                <a href="{{ route('admin.candidates.index', array_merge(request()->except('page'), ['sheet_config_id' => $tab['config_id'], 'sheet_name' => $tab['name']])) }}">
                    <i class="fa fa-file-excel-o"></i> <strong>{{ $tab['tracker_label'] }}</strong>: {{ $tab['display_name'] ?? $tab['name'] }}
                    <span class="badge" style="margin-left:4px;">{{ number_format($tab['count']) }}</span>
                </a>
            </li>
            @endforeach
        </ul>
    </div>
    @endif

    @if(!empty($reportFilterLabel))
    <div class="alert alert-info" style="display:flex;align-items:center;justify-content:space-between;margin-bottom:15px;">
        <span><i class="fa fa-filter"></i> Showing: <strong>{{ $reportFilterLabel }}</strong></span>
        <a href="{{ route('admin.candidates.index') }}" class="btn btn-default btn-sm">Clear Report Filter</a>
    </div>
    @endif

    <div class="box box-default">
        <div class="box-header with-border">
            <h3 class="box-title">Filter Candidates</h3>
        </div>
        <div class="box-body">
            <form action="{{ route('admin.candidates.index') }}" method="GET" class="form-inline">
                @if(!empty($activeConfigId))
                    <input type="hidden" name="sheet_config_id" value="{{ $activeConfigId }}">
                @endif
                @if(!empty($activeSheet))
                    <input type="hidden" name="sheet_name" value="{{ $activeSheet }}">
                @endif
                @if(request('report_metric'))
                    <input type="hidden" name="report_metric" value="{{ request('report_metric') }}">
                @endif
                @if(request('report_year'))
                    <input type="hidden" name="report_year" value="{{ request('report_year') }}">
                @endif
                @if(request('report_month'))
                    <input type="hidden" name="report_month" value="{{ request('report_month') }}">
                @endif
                <div class="form-group">
                    <input type="text" name="search" class="form-control" placeholder="Search candidate name..." value="{{ request('search') }}" style="min-width: 200px;">
                </div>
                <div class="form-group" style="margin-left: 10px;">
                    <select name="job_opening_id" class="form-control">
                        <option value="">All Job Openings</option>
                        @foreach($jobOpenings as $job)
                            <option value="{{ $job->id }}" {{ request('job_opening_id') == $job->id ? 'selected' : '' }}>{{ $job->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group" style="margin-left: 10px;">
                    <select name="stage_id" class="form-control">
                        <option value="">All Stages</option>
                        @foreach($stages as $stage)
                            <option value="{{ $stage->id }}" {{ request('stage_id') == $stage->id ? 'selected' : '' }}>{{ $stage->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group" style="margin-left: 10px;">
                    <select name="recommendation" class="form-control">
                        <option value="">All Recommendations</option>
                        @foreach($recommendationBands as $band)
                            <option value="{{ $band['label'] }}" {{ request('recommendation') == $band['label'] ? 'selected' : '' }}>{{ $band['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group" style="margin-left: 10px;">
                    <input type="number" name="min_score" class="form-control" placeholder="Min Score" min="0" max="100" value="{{ request('min_score') }}">
                </div>
                <button type="submit" class="btn btn-primary" style="margin-left: 10px;">Filter</button>
                <a href="{{ route('admin.candidates.index') }}" class="btn btn-default" style="margin-left: 5px;">Clear</a>
            </form>
        </div>
    </div>

    <div class="box">
        <div class="box-body table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Candidate Name</th>
                        <th>Sheet / Dept</th>
                        <th>Source</th>
                        <th>Job Opening</th>
                        <th>Email</th>
                        <th>Mobile</th>
                        <th>Current Stage</th>
                        <th>Score</th>
                        <th>Recommendation</th>
                        <th>Experience</th>
                        <th>Applied Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($candidates as $candidate)
                    <tr>
                        <td>{{ $candidate->first_name }} {{ $candidate->last_name }}</td>
                        <td>
                            @if(!empty($candidate->sheet_name))
                                <span class="label label-info" style="font-size:11px;">{{ $candidate->sheet_name }}</span>
                                @if(!empty($candidate->sheet_department) && strtolower($candidate->sheet_department) !== strtolower($candidate->sheet_name))
                                    <div style="font-size:11px;opacity:0.8;margin-top:2px;">{{ $candidate->sheet_department }}</div>
                                @endif
                            @else
                                <span class="text-muted">Portal Only</span>
                            @endif
                        </td>
                        <td>
                            @php $displaySource = $candidate->display_source; @endphp
                            @if(strcasecmp($displaySource, 'Website') === 0)
                                <span class="label label-success">Website</span>
                            @elseif($displaySource !== '')
                                <span class="label label-default">{{ $displaySource }}</span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>{{ $candidate->jobOpening->title ?? 'N/A' }}</td>
                        <td>{{ $candidate->email }}</td>
                        <td>{{ $candidate->mobile }}</td>
                        <td>
                            @can('candidate.update')
                                <button type="button"
                                    class="label stage-update-badge"
                                    style="background: {{ $candidate->currentStage->color_code ?? '#333' }}; border: none; cursor: pointer;"
                                    title="Click to update status"
                                    data-toggle="modal"
                                    data-target="#updateStageModal"
                                    data-candidate-id="{{ $candidate->id }}"
                                    data-candidate-name="{{ $candidate->first_name }} {{ $candidate->last_name }}"
                                    data-current-stage="{{ $candidate->current_stage_id }}">
                                    {{ $candidate->currentStage->name ?? 'N/A' }}
                                    <i class="fa fa-caret-down" style="margin-left: 3px;"></i>
                                </button>
                            @else
                                <span class="label" style="background: {{ $candidate->currentStage->color_code ?? '#333' }}">
                                    {{ $candidate->currentStage->name ?? 'N/A' }}
                                </span>
                            @endcan
                        </td>
                        <td>
                            @if(!is_null($candidate->total_score))
                                <strong>{{ number_format($candidate->total_score, 1) }}</strong>/100
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>
                            @if($candidate->recommendation)
                                @php $recMeta = app(\App\Services\RecruitmentScoringService::class)->getRecommendationMeta($candidate->recommendation); @endphp
                                <span class="label label-{{ $recMeta['class'] ?? 'default' }}">{{ $candidate->recommendation }}</span>
                            @else
                                <span class="text-muted">Pending</span>
                            @endif
                        </td>
                        <td>
                            @php
                                $expRaw = trim((string) ($candidate->total_experience ?? ''));
                            @endphp
                            @if($expRaw === '')
                                <span class="text-muted">—</span>
                            @elseif(is_numeric($expRaw))
                                {{ $expRaw }} Yrs
                            @else
                                {{ $expRaw }}
                            @endif
                        </td>
                        <td>{{ \Carbon\Carbon::parse($candidate->applied_date)->format('d M, Y') }}</td>
                        <td>
                            <a href="{{ route('admin.candidates.show', $candidate->id) }}" class="btn btn-xs btn-info"><i class="fa fa-eye"></i> View</a>
                            <a href="{{ route('admin.candidates.edit', $candidate->id) }}" class="btn btn-xs btn-primary"><i class="fa fa-edit"></i> Edit</a>
                            <form action="{{ route('admin.candidates.destroy', $candidate->id) }}" method="POST" style="display:inline;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-xs btn-danger" onclick="return confirm('Are you sure?')"><i class="fa fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="12" class="text-center">No candidates found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
            {{ $candidates->links() }}
        </div>
    </div>
</section>

<!-- Add Candidate Modal -->
<div class="modal fade" id="addCandidateModal" tabindex="-1" role="dialog" aria-labelledby="addCandidateModalLabel">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form action="{{ route('admin.candidates.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" id="addCandidateModalLabel">Add New Candidate</h4>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <!-- Google Sheet Tab (Tracker + Department Sheet) -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="sheet_target">Google Drive Tracker &amp; Sheet Tab</label>
                                <select name="sheet_target" id="sheet_target" class="form-control">
                                    @php
                                        $defaultTarget = (!empty($activeConfigId) && !empty($activeSheet))
                                            ? ($activeConfigId . '|' . $activeSheet)
                                            : '1|Akalp-Recruitment Tracker';
                                    @endphp
                                    @foreach(($sheetTabs ?? []) as $t)
                                        @php $optVal = $t['config_id'] . '|' . $t['name']; @endphp
                                        <option value="{{ $optVal }}" {{ $defaultTarget === $optVal ? 'selected' : '' }}>
                                            {{ $t['tracker_label'] }} — {{ $t['display_name'] ?? $t['name'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <!-- Department -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="sheet_department">Department</label>
                                <input type="text" name="sheet_department" id="sheet_department" class="form-control" value="{{ !empty($activeSheet) ? $activeSheet : '' }}" placeholder="e.g. IT, Political, Management, Social Media">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="sheet_manager">Manager / Hiring Mgr.</label>
                                <input type="text" name="sheet_manager" id="sheet_manager" class="form-control" placeholder="e.g. Masiha, Sonam, Neeraj">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="sheet_recruiter">Recruiter</label>
                                <input type="text" name="sheet_recruiter" id="sheet_recruiter" class="form-control" value="{{ auth()->user()->first_name ?? '' }}" placeholder="Recruiter name">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="sheet_source">Source</label>
                                <input type="text" name="sheet_source" id="sheet_source" list="recruitment_source_list" class="form-control" placeholder="Indeed, Naukri, LinkedIn...">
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
                    </div>

                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="sheet_open_date">Open Date</label>
                                <input type="date" name="sheet_open_date" id="sheet_open_date" class="form-control">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="applied_date">Calling / Applied Date</label>
                                <input type="date" name="applied_date" id="applied_date" class="form-control" value="{{ date('Y-m-d') }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="sheet_interview_date">Interview Date</label>
                                <input type="date" name="sheet_interview_date" id="sheet_interview_date" class="form-control">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="offer_date">Offer Date</label>
                                <input type="date" name="offer_date" id="offer_date" class="form-control">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="joining_date">Joining Date</label>
                                <input type="date" name="joining_date" id="joining_date" class="form-control">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="sheet_communication">Communication</label>
                                <input type="text" name="sheet_communication" id="sheet_communication" class="form-control" placeholder="e.g. Good, Average, Excellent">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="sheet_comment">Comment</label>
                                <input type="text" name="sheet_comment" id="sheet_comment" class="form-control" placeholder="Additional sheet comment">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <!-- First Name -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="first_name">First Name <span class="text-danger">*</span></label>
                                <input type="text" name="first_name" id="first_name" class="form-control" required placeholder="Enter First Name">
                            </div>
                        </div>
                        <!-- Last Name -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="last_name">Last Name <span class="text-danger">*</span></label>
                                <input type="text" name="last_name" id="last_name" class="form-control" required placeholder="Enter Last Name">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Email -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="email">Email <span class="text-danger">*</span></label>
                                <input type="email" name="email" id="email" class="form-control" required placeholder="Enter Email">
                            </div>
                        </div>
                        <!-- Mobile -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="mobile">Mobile <span class="text-danger">*</span></label>
                                <input type="text" name="mobile" id="mobile" class="form-control" required placeholder="Enter Mobile Number">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Job Opening -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="job_opening_id">Job Opening <span class="text-danger">*</span></label>
                                <select name="job_opening_id" id="job_opening_id" class="form-control" required>
                                    <option value="">Select Job Opening</option>
                                    @foreach($jobOpenings as $job)
                                        <option value="{{ $job->id }}">{{ $job->title }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <!-- Recruitment Stage -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="current_stage_id">Current Stage</label>
                                <select name="current_stage_id" id="current_stage_id" class="form-control">
                                    <option value="">Default (Applied)</option>
                                    @foreach($stages as $stage)
                                        <option value="{{ $stage->id }}">{{ $stage->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Location -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="current_location">Current Location</label>
                                <select name="current_location" id="current_location" class="form-control select2">
                                    <option value="">Select Location</option>
                                    @foreach($business_locations as $loc_id => $loc_name)
                                        <option value="{{ $loc_name }}">{{ $loc_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <!-- Experience -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="total_experience">Total Experience</label>
                                <input type="text" name="total_experience" id="total_experience" class="form-control" placeholder="e.g. 3 Yrs or 3">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Current Company -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="current_company">Current Company</label>
                                <input type="text" name="current_company" id="current_company" class="form-control" placeholder="Company Name">
                            </div>
                        </div>
                        <!-- Notice Period -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="notice_period">Notice Period</label>
                                <input type="text" name="notice_period" id="notice_period" class="form-control" placeholder="e.g. 30 days, Immediate">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Current Salary -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="current_salary">Current Salary</label>
                                <input type="text" name="current_salary" id="current_salary" class="form-control" placeholder="e.g. 5,00,000">
                            </div>
                        </div>
                        <!-- Expected Salary -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="expected_salary">Expected Salary</label>
                                <input type="text" name="expected_salary" id="expected_salary" class="form-control" placeholder="e.g. 8,00,000">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <!-- LinkedIn URL -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="linkedin_url">LinkedIn URL</label>
                                <input type="url" name="linkedin_url" id="linkedin_url" class="form-control" placeholder="https://linkedin.com/in/...">
                            </div>
                        </div>
                        <!-- Portfolio URL -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="portfolio_url">Portfolio URL</label>
                                <input type="url" name="portfolio_url" id="portfolio_url" class="form-control" placeholder="https://...">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Skills -->
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="skills">Skills</label>
                                <input type="text" name="skills" id="skills" class="form-control" placeholder="e.g. PHP, Laravel, Vue.js (comma separated)">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Resume Upload -->
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="resume">Resume / CV (PDF, DOC, DOCX - max 5MB) <small class="text-primary" style="font-weight:600;">(Auto-fills form fields)</small></label>
                                <div class="input-group">
                                    <input type="file" name="resume" id="resume" class="form-control" accept=".pdf,.doc,.docx">
                                    <span class="input-group-btn" id="cancel_resume_upload_wrap" style="display:none;">
                                        <button type="button" class="btn btn-danger" id="cancel_resume_upload_btn" title="Cancel / remove selected CV">
                                            <i class="fa fa-times"></i> Cancel Upload
                                        </button>
                                    </span>
                                </div>
                                <small id="resume_parse_status" class="help-block" style="display:none; margin-top:6px;"></small>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Cover Letter -->
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="cover_letter">Cover Letter</label>
                                <textarea name="cover_letter" id="cover_letter" class="form-control" rows="4" placeholder="Enter Cover Letter or notes"></textarea>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-success">Save Candidate</button>
                </div>
            </form>
        </div>
    </div>
</div>

@can('candidate.update')
<div class="modal fade" id="updateStageModal" tabindex="-1" role="dialog" aria-labelledby="updateStageModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="updateStageForm" method="POST" action="">
                @csrf
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" id="updateStageModalLabel">Update Status</h4>
                </div>
                <div class="modal-body">
                    <p class="text-muted" id="updateStageCandidateName" style="margin-top: 0;"></p>
                    <div class="form-group">
                        <label for="modal_stage_id">Status / Stage</label>
                        <select name="stage_id" id="modal_stage_id" class="form-control" required>
                            @foreach($stages as $stage)
                                <option value="{{ $stage->id }}">{{ $stage->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="modal_stage_notes">Remarks (optional)</label>
                        <textarea name="notes" id="modal_stage_notes" class="form-control" rows="2" placeholder="Reason for status change"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">Update Status</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan
<!-- Google Sheet Sync Setup Modal (Multi-Tracker) -->
@if(!empty($sheetSyncConfigs) && count($sheetSyncConfigs) > 0)
<div class="modal fade" id="googleSheetSyncModal" tabindex="-1" role="dialog" aria-labelledby="googleSheetSyncModalLabel">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title" id="googleSheetSyncModalLabel"><i class="fa fa-table text-success"></i> Google Sheet Two-Way Sync Settings (All Trackers)</h4>
            </div>
            <div class="modal-body">
                <ul class="nav nav-tabs" role="tablist" style="margin-bottom:14px;">
                    @foreach($sheetSyncConfigs as $idx => $cfg)
                    <li class="{{ $idx === 0 ? 'active' : '' }}">
                        <a href="#tracker_cfg_tab_{{ $cfg->id }}" data-toggle="tab">
                            <strong>{{ $cfg->short_label }}</strong>
                            @if(!empty($cfg->webapp_url))
                                <span class="label label-success" style="margin-left:4px;">Live</span>
                            @endif
                        </a>
                    </li>
                    @endforeach
                </ul>

                <div class="tab-content">
                    @foreach($sheetSyncConfigs as $idx => $cfg)
                    <div class="tab-pane {{ $idx === 0 ? 'active' : '' }}" id="tracker_cfg_tab_{{ $cfg->id }}">
                        <form action="{{ route('admin.recruitment.sheet_sync.config') }}" method="POST">
                            @csrf
                            <input type="hidden" name="config_id" value="{{ $cfg->id }}">
                            <div class="form-group">
                                <label>Google Spreadsheet URL</label>
                                <input type="url" name="spreadsheet_url" class="form-control" value="{{ $cfg->spreadsheet_url }}" required>
                            </div>
                            <div class="form-group">
                                <label>Google Apps Script Web App URL <small class="text-muted">(enables live two-way sync for {{ $cfg->short_label }})</small></label>
                                <input type="url" name="webapp_url" class="form-control" value="{{ $cfg->webapp_url }}" placeholder="https://script.google.com/macros/s/.../exec">
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Sync Secret Token</label>
                                        <input type="text" name="sync_secret" class="form-control" value="{{ $cfg->sync_secret }}" readonly>
                                    </div>
                                </div>
                                <div class="col-md-6" style="padding-top:26px;">
                                    <label style="margin-right:14px;">
                                        <input type="checkbox" name="auto_sync_enabled" value="1" {{ !empty($cfg->auto_sync_enabled) ? 'checked' : '' }}>
                                        Auto-Push to Drive
                                    </label>
                                    <label>
                                        <input type="checkbox" name="sync_after_save" value="1" checked>
                                        Pull on Save
                                    </label>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-save"></i> Save &amp; Connect {{ $cfg->short_label }}</button>
                        </form>

                        <hr>
                        <h5><strong>Apps Script Setup for {{ $cfg->short_label }}:</strong></h5>
                        <ol style="font-size:12px;">
                            <li>Open <a href="{{ $cfg->spreadsheet_url }}" target="_blank"><strong>{{ $cfg->spreadsheet_name }}</strong></a> in Google Sheets (if it is an <code>.xlsx</code> file on Drive, click <em>File &rarr; Save as Google Sheets</em> first so Apps Script is available).</li>
                            <li>Click <strong>Extensions &rarr; Apps Script</strong>, paste the script below, and click <strong>Save</strong>.</li>
                            <li>Click <strong>Deploy &rarr; New deployment &rarr; Web app</strong> (Execute as: <em>Me</em>, Who has access: <em>Anyone</em>), then paste the Web App URL above.</li>
                        </ol>
                        <div class="form-group">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;">
                                <label style="margin:0;"><code>Code.gs</code> for {{ $cfg->short_label }}</label>
                                <button type="button" class="btn btn-xs btn-default" onclick="var el=document.getElementById('apps_script_cfg_{{ $cfg->id }}');el.select();document.execCommand('copy');if(typeof toastr!=='undefined')toastr.success('Apps Script copied!');">
                                    <i class="fa fa-copy"></i> Copy Code
                                </button>
                            </div>
                            <textarea id="apps_script_cfg_{{ $cfg->id }}" class="form-control" rows="7" readonly style="font-family:monospace;font-size:11px;">{{ $appsScriptsByConfig[$cfg->id] ?? '' }}</textarea>
                        </div>

                        <hr>
                        <form action="{{ route('admin.recruitment.sheet_sync.upload') }}" method="POST" enctype="multipart/form-data" class="form-inline">
                            @csrf
                            <input type="hidden" name="config_id" value="{{ $cfg->id }}">
                            <label style="margin-right:8px;">Manual <code>.xlsx</code> sync:</label>
                            <input type="file" name="sheet_file" accept=".xlsx" class="form-control input-sm" required>
                            <label style="margin:0 8px;font-weight:400;">
                                <input type="checkbox" name="prune_missing" value="1"> Remove deleted rows
                            </label>
                            <button type="submit" class="btn btn-warning btn-xs"><i class="fa fa-upload"></i> Sync {{ $cfg->short_label }}</button>
                        </form>
                    </div>
                    @endforeach
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endif

@endsection

@section('javascript')
<script type="text/javascript">
    $(document).ready(function () {
        @can('candidate.update')
        var moveStageUrlTemplate = @json(route('admin.candidates.move_stage', 999999));

        $('#updateStageModal').on('show.bs.modal', function (event) {
            var button = $(event.relatedTarget);
            var candidateId = button.data('candidate-id');
            var candidateName = button.data('candidate-name');
            var currentStage = button.data('current-stage');

            $('#updateStageModalLabel').text('Update Status');
            $('#updateStageCandidateName').html('<strong>' + candidateName + '</strong>');
            $('#updateStageForm').attr('action', moveStageUrlTemplate.replace('999999', candidateId));
            $('#modal_stage_id').val(currentStage);
            $('#modal_stage_notes').val('');
        });
        @endcan

        function ensurePdfJsLoaded() {
            return new Promise(function (resolve, reject) {
                if (window.pdfjsLib) {
                    resolve(window.pdfjsLib);
                    return;
                }
                var script = document.createElement('script');
                script.src = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js';
                script.onload = function () {
                    if (window.pdfjsLib) {
                        window.pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
                        resolve(window.pdfjsLib);
                    } else {
                        reject(new Error('pdfjsLib unavailable'));
                    }
                };
                script.onerror = function () { reject(new Error('Failed to load PDF.js')); };
                document.head.appendChild(script);
            });
        }

        function extractPdfTextInBrowser(file) {
            return ensurePdfJsLoaded().then(function (pdfjsLib) {
                return new Promise(function (resolve, reject) {
                    var reader = new FileReader();
                    reader.onload = function (e) {
                        var typedArray = new Uint8Array(e.target.result);
                        pdfjsLib.getDocument({ data: typedArray }).promise.then(function (pdf) {
                            var pagePromises = [];
                            var maxPages = Math.min(pdf.numPages, 10);
                            for (var p = 1; p <= maxPages; p++) {
                                (function (pageNum) {
                                    pagePromises.push(
                                        pdf.getPage(pageNum).then(function (page) {
                                            return page.getTextContent().then(function (content) {
                                                var lines = [];
                                                var curLine = [];
                                                var lastY = null;
                                                (content.items || []).forEach(function (item) {
                                                    var str = (item.str || '').trim();
                                                    if (!str) return;
                                                    var y = item.transform ? Math.round(item.transform[5]) : null;
                                                    if (lastY !== null && y !== null && Math.abs(y - lastY) > 4) {
                                                        if (curLine.length) lines.push(curLine.join(' '));
                                                        curLine = [str];
                                                    } else {
                                                        curLine.push(str);
                                                    }
                                                    lastY = y;
                                                });
                                                if (curLine.length) lines.push(curLine.join(' '));
                                                return lines.join('\n');
                                            });
                                        })
                                    );
                                })(p);
                            }
                            Promise.all(pagePromises).then(function (pagesText) {
                                resolve(pagesText.join('\n'));
                            }).catch(reject);
                        }).catch(reject);
                    };
                    reader.onerror = reject;
                    reader.readAsArrayBuffer(file);
                });
            });
        }

        // Auto-extract candidate details when a CV / Resume is selected
        var currentParseXhr = null;
        var autoFilledFields = [];
        var parseRequestToken = 0;

        $('#addCandidateModal').on('click', '#cancel_resume_upload_btn', function () {
            parseRequestToken++;
            if (currentParseXhr && currentParseXhr.readyState !== 4) {
                currentParseXhr.abort();
                currentParseXhr = null;
            }
            $('#addCandidateModal #resume').val('');
            $('#cancel_resume_upload_wrap').hide();
            $('#resume_parse_status').hide().html('');
            autoFilledFields.forEach(function (key) {
                $('#addCandidateModal #' + key).val('');
            });
            autoFilledFields = [];
        });

        $('#addCandidateModal').on('change', '#resume', function () {
            var fileInput = this;
            if (!fileInput.files || !fileInput.files.length) {
                $('#cancel_resume_upload_wrap').hide();
                $('#resume_parse_status').hide().html('');
                return;
            }

            var myToken = ++parseRequestToken;
            if (currentParseXhr && currentParseXhr.readyState !== 4) {
                currentParseXhr.abort();
            }

            var file = fileInput.files[0];
            var isPdf = /\.pdf$/i.test(file.name) || file.type === 'application/pdf';
            var $status = $('#resume_parse_status');
            $('#cancel_resume_upload_wrap').show();
            $status.show().css('color', '#245b80').html('<i class="fa fa-spinner fa-spin"></i> Extracting details from CV...');

            function sendToServer(extractedText) {
                if (myToken !== parseRequestToken) return;
                var formData = new FormData();
                formData.append('resume', file);
                if (extractedText) {
                    formData.append('extracted_text', extractedText);
                }
                formData.append('_token', '{{ csrf_token() }}');

                currentParseXhr = $.ajax({
                    url: "{{ route('admin.candidates.parse_resume') }}",
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function (res) {
                        if (myToken !== parseRequestToken) return;
                        if (res && res.success && res.data) {
                            autoFilledFields = [];
                            var fieldMap = [
                                'first_name', 'last_name', 'email', 'mobile',
                                'total_experience', 'current_company', 'notice_period',
                                'current_salary', 'expected_salary', 'linkedin_url',
                                'portfolio_url', 'skills', 'cover_letter'
                            ];
                            fieldMap.forEach(function (key) {
                                var val = res.data[key];
                                if (val && String(val).trim() !== '') {
                                    var $el = $('#addCandidateModal #' + key);
                                    if ($el.length) {
                                        $el.val(val);
                                        autoFilledFields.push(key);
                                        $el.css('background-color', '#ecfdf5');
                                        setTimeout(function () { $el.css('background-color', ''); }, 2200);
                                    }
                                }
                            });

                            if (res.filled_count > 0) {
                                $status.css('color', '#059669').html('<i class="fa fa-check-circle"></i> ' + res.msg);
                                if (typeof toastr !== 'undefined') toastr.success(res.msg);
                            } else {
                                $status.css('color', '#d97706').html('<i class="fa fa-info-circle"></i> ' + res.msg);
                            }
                        } else {
                            $status.css('color', '#dc2626').html((res && res.msg) ? res.msg : 'Could not extract details.');
                        }
                    },
                    error: function (xhr, textStatus) {
                        if (textStatus === 'abort' || myToken !== parseRequestToken) return;
                        var msg = (xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : 'Could not parse CV automatically.';
                        $status.css('color', '#dc2626').html('<i class="fa fa-exclamation-circle"></i> ' + msg);
                    }
                });
            }

            if (isPdf) {
                extractPdfTextInBrowser(file)
                    .then(function (txt) { sendToServer(txt || ''); })
                    .catch(function () { sendToServer(''); });
            } else {
                sendToServer('');
            }
        });
    });
</script>
@endsection
