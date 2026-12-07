@extends('layouts.guest')
@section('title', 'Careers - Current Openings')

@section('content')
<!-- Google Fonts -->
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<!-- Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">

<style>
    body {
        font-family: 'Outfit', sans-serif;
        background: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%);
        min-height: 100vh;
        color: #2d3748;
    }
    
    .hero-section {
        background: linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%);
        color: #fff;
        padding: 80px 0;
        text-align: center;
        border-bottom-left-radius: 40px;
        border-bottom-right-radius: 40px;
        box-shadow: 0 10px 30px rgba(79, 70, 229, 0.15);
        position: relative;
        overflow: hidden;
        margin-bottom: 50px;
    }
    
    .hero-section::before {
        content: '';
        position: absolute;
        top: -50%;
        left: -30%;
        width: 100%;
        height: 200%;
        background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 60%);
        pointer-events: none;
    }

    .hero-title {
        font-size: 42px;
        font-weight: 700;
        margin-bottom: 15px;
        letter-spacing: -0.5px;
        animation: fadeInUp 0.8s ease-out;
    }

    .hero-subtitle {
        font-size: 18px;
        font-weight: 300;
        opacity: 0.9;
        max-width: 600px;
        margin: 0 auto;
        animation: fadeInUp 1s ease-out;
    }

    /* Filters Section */
    .filter-card {
        background: rgba(255, 255, 255, 0.9);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.6);
        border-radius: 20px;
        padding: 25px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04);
        margin-top: -80px;
        z-index: 10;
        position: relative;
        animation: fadeInUp 1.1s ease-out;
    }

    .filter-form .form-group {
        margin-bottom: 15px;
    }

    .filter-form .form-control {
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        height: 45px;
        padding: 10px 15px;
        font-size: 14px;
        color: #4a5568;
        box-shadow: none;
        transition: all 0.3s;
    }

    .filter-form .form-control:focus {
        border-color: #4f46e5;
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
    }

    .filter-btn {
        background: #4f46e5;
        color: #fff;
        font-weight: 600;
        height: 45px;
        border-radius: 10px;
        border: none;
        transition: all 0.3s;
        width: 100%;
    }

    .filter-btn:hover {
        background: #3b82f6;
        color: #fff;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(79, 70, 229, 0.25);
    }

    .clear-btn {
        background: #f7fafc;
        color: #4a5568;
        font-weight: 600;
        height: 45px;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        transition: all 0.3s;
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
    }

    .clear-btn:hover {
        background: #edf2f7;
        color: #2d3748;
        text-decoration: none;
    }

    /* Job Card Styling */
    .job-card {
        background: #ffffff;
        border-radius: 20px;
        border: 1px solid rgba(0, 0, 0, 0.03);
        padding: 30px;
        margin-bottom: 30px;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.02);
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        animation: fadeInUp 1.2s ease-out;
        position: relative;
        overflow: hidden;
    }

    .job-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 4px;
        height: 100%;
        background: #4f46e5;
        opacity: 0;
        transition: opacity 0.3s;
    }

    .job-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 20px 35px rgba(0, 0, 0, 0.08);
    }

    .job-card:hover::before {
        opacity: 1;
    }

    .job-title {
        font-size: 22px;
        font-weight: 700;
        color: #1a202c;
        margin-top: 0;
        margin-bottom: 15px;
        transition: color 0.3s;
    }

    .job-card:hover .job-title {
        color: #4f46e5;
    }

    .job-meta-item {
        font-size: 14px;
        color: #718096;
        margin-right: 20px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-bottom: 10px;
    }

    .job-meta-item i {
        color: #4f46e5;
    }

    .job-description {
        color: #4a5568;
        font-size: 15px;
        line-height: 1.6;
        margin: 15px 0 25px 0;
    }

    .badge-job-type {
        background: rgba(79, 70, 229, 0.08);
        color: #4f46e5;
        font-weight: 600;
        font-size: 12px;
        padding: 6px 12px;
        border-radius: 30px;
        text-transform: uppercase;
        display: inline-block;
        margin-bottom: 15px;
    }

    .badge-dept {
        background: rgba(59, 130, 246, 0.08);
        color: #3b82f6;
        font-weight: 600;
        font-size: 12px;
        padding: 6px 12px;
        border-radius: 30px;
        text-transform: uppercase;
        display: inline-block;
        margin-bottom: 15px;
        margin-left: 5px;
    }

    .action-btn-group {
        display: flex;
        gap: 15px;
    }

    .btn-apply {
        background: #4f46e5;
        color: #fff;
        font-weight: 600;
        padding: 10px 24px;
        border-radius: 12px;
        border: none;
        transition: all 0.3s;
        text-decoration: none;
        display: inline-block;
        text-align: center;
    }

    .btn-apply:hover {
        background: #3b82f6;
        color: #fff;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(79, 70, 229, 0.2);
        text-decoration: none;
    }

    .btn-details {
        background: #fff;
        color: #4a5568;
        font-weight: 600;
        padding: 10px 24px;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        transition: all 0.3s;
        text-decoration: none;
        display: inline-block;
        text-align: center;
    }

    .btn-details:hover {
        background: #f7fafc;
        color: #2d3748;
        border-color: #cbd5e0;
        text-decoration: none;
    }

    /* Animations */
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* Custom Responsive layout helpers */
    .row-flex {
        display: flex;
        flex-wrap: wrap;
        margin-right: -15px;
        margin-left: -15px;
    }
</style>

<!-- Hero Banner -->
<div class="hero-section">
    <div class="container">
        <h1 class="hero-title">Discover Your Next Dream Career</h1>
        <p class="hero-subtitle">Join our dynamic team and make a difference. We are looking for talented, passionate people to build the future with us.</p>
    </div>
</div>

<div class="container" style="padding-bottom: 80px;">
    @if(session('success'))
    <div class="row">
        <div class="col-md-10 col-md-offset-1">
            <div class="alert alert-success alert-dismissible" style="border-radius: 20px; border: none; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; padding: 25px; box-shadow: 0 10px 25px rgba(16, 185, 129, 0.25); margin-top: -30px; margin-bottom: 40px; position: relative;">
                <button type="button" class="close" data-dismiss="alert" aria-hidden="true" style="color: white; opacity: 0.9; font-size: 24px; right: 20px; top: 20px;">&times;</button>
                <div style="display: flex; align-items: center; gap: 18px;">
                    <i class="fa fa-check-circle" style="font-size: 36px; display: inline-block; vertical-align: middle;"></i>
                    <div style="display: inline-block; vertical-align: middle;">
                        <h4 style="margin: 0 0 6px 0; font-weight: 700; font-size: 18px; color: white;">Application Submitted!</h4>
                        <p style="margin: 0; font-size: 14px; opacity: 0.95; color: white; font-weight: 400;">{{ session('success') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Filters Container -->
    <div class="row">
        <div class="col-md-10 col-md-offset-1">
            <div class="filter-card">
                <form action="{{ route('career.index') }}" method="GET" class="filter-form">
                    <div class="row-flex">
                        <div class="col-md-4 form-group">
                            <label style="font-size: 13px; font-weight: 600; color: #4a5568; margin-bottom: 8px;">Department</label>
                            <select name="department_id" class="form-control">
                                <option value="">All Departments</option>
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}" {{ request('department_id') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label style="font-size: 13px; font-weight: 600; color: #4a5568; margin-bottom: 8px;">Job Type</label>
                            <select name="job_type" class="form-control">
                                <option value="">All Types</option>
                                <option value="Full Time" {{ request('job_type') == 'Full Time' ? 'selected' : '' }}>Full Time</option>
                                <option value="Part Time" {{ request('job_type') == 'Part Time' ? 'selected' : '' }}>Part Time</option>
                                <option value="Internship" {{ request('job_type') == 'Internship' ? 'selected' : '' }}>Internship</option>
                                <option value="Contract" {{ request('job_type') == 'Contract' ? 'selected' : '' }}>Contract</option>
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label style="font-size: 13px; font-weight: 600; color: #4a5568; margin-bottom: 8px;">Location</label>
                            <input type="text" name="location" class="form-control" placeholder="Search by location..." value="{{ request('location') }}">
                        </div>
                        <div class="col-md-2 form-group" style="padding-top: 25px; display: flex; gap: 8px;">
                            <button type="submit" class="filter-btn"><i class="fa fa-search"></i> Search</button>
                            @if(request()->filled('department_id') || request()->filled('job_type') || request()->filled('location'))
                                <a href="{{ route('career.index') }}" class="clear-btn" title="Clear Filters"><i class="fa fa-refresh"></i></a>
                            @endif
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Job Cards List -->
    <div class="row" style="margin-top: 40px;">
        <div class="col-md-10 col-md-offset-1">
            <div class="row-flex">
                @forelse($jobOpenings as $job)
                <div class="col-md-6" style="display: flex;">
                    <div class="job-card" style="width: 100%; display: flex; flex-direction: column; justify-content: space-between;">
                        <div>
                            <div>
                                <span class="badge-job-type">{{ $job->job_type }}</span>
                                <span class="badge-dept">{{ $job->department->name ?? 'General' }}</span>
                            </div>
                            <h3 class="job-title">{{ $job->title }}</h3>
                            
                            <div style="margin-bottom: 12px;">
                                <div class="job-meta-item">
                                    <i class="fa fa-map-marker"></i> {{ $job->location ?? 'Remote' }}
                                </div>
                                <div class="job-meta-item">
                                    <i class="fa fa-briefcase"></i> {{ $job->experience_required ?? 'Not Specified' }}
                                </div>
                                @if($job->salary_range)
                                <div class="job-meta-item">
                                    <i class="fa fa-money"></i> {{ $job->salary_range }}
                                </div>
                                @endif
                            </div>
                            
                            <div class="job-description">
                                {{ Str::limit(strip_tags($job->description), 140) }}
                            </div>
                        </div>
                        
                        <div class="action-btn-group">
                            <a href="{{ route('career.show', $job->id) }}" class="btn-details">View Details</a>
                            <a href="{{ route('career.apply', $job->id) }}" class="btn-apply">Apply Now</a>
                        </div>
                    </div>
                </div>
                @empty
                <div class="col-md-12 text-center" style="margin-top: 40px;">
                    <div class="alert alert-info" style="border-radius: 15px; padding: 30px; box-shadow: 0 10px 20px rgba(0,0,0,0.02); background-color: #fff; border: 1px solid #e2e8f0; color: #4a5568;">
                        <i class="fa fa-info-circle fa-2x" style="color: #4f46e5; margin-bottom: 10px;"></i>
                        <p style="font-size: 16px; font-weight: 500;">There are currently no open positions matching your filters.</p>
                        <a href="{{ route('career.index') }}" style="color: #4f46e5; font-weight: 600; text-decoration: underline; margin-top: 5px; display: inline-block;">View all openings</a>
                    </div>
                </div>
                @endforelse
            </div>
            
            <!-- Pagination -->
            <div class="text-center" style="margin-top: 30px;">
                {{ $jobOpenings->appends(request()->query())->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
