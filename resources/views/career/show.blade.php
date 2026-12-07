@extends('layouts.guest')
@section('title', $jobOpening->title . ' - Job Details')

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
        padding: 60px 0 100px 0;
        border-bottom-left-radius: 40px;
        border-bottom-right-radius: 40px;
        box-shadow: 0 10px 30px rgba(79, 70, 229, 0.15);
        position: relative;
        overflow: hidden;
    }
    
    .back-link {
        color: rgba(255,255,255,0.8);
        text-decoration: none;
        font-weight: 500;
        font-size: 14px;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 20px;
        transition: color 0.3s;
    }

    .back-link:hover {
        color: #fff;
        text-decoration: none;
    }

    .hero-title {
        font-size: 36px;
        font-weight: 700;
        margin-top: 0;
        margin-bottom: 15px;
        letter-spacing: -0.5px;
        animation: fadeInUp 0.8s ease-out;
    }

    .badge-job-type {
        background: rgba(255, 255, 255, 0.2);
        color: #fff;
        font-weight: 600;
        font-size: 12px;
        padding: 6px 14px;
        border-radius: 30px;
        text-transform: uppercase;
        display: inline-block;
    }

    .badge-dept {
        background: rgba(255, 255, 255, 0.15);
        color: #fff;
        font-weight: 600;
        font-size: 12px;
        padding: 6px 14px;
        border-radius: 30px;
        text-transform: uppercase;
        display: inline-block;
        margin-left: 5px;
    }

    /* Main Container Card */
    .details-card {
        background: #ffffff;
        border-radius: 24px;
        border: 1px solid rgba(255, 255, 255, 0.8);
        padding: 40px;
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.05);
        margin-top: -60px;
        margin-bottom: 60px;
        z-index: 10;
        position: relative;
        animation: fadeInUp 1s ease-out;
    }

    .meta-box {
        background: #f7fafc;
        border-radius: 16px;
        padding: 20px 25px;
        margin-bottom: 30px;
        border: 1px solid #edf2f7;
    }

    .meta-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
    }

    .meta-label {
        font-size: 13px;
        color: #718096;
        text-transform: uppercase;
        font-weight: 600;
        margin-bottom: 4px;
    }

    .meta-value {
        font-size: 16px;
        color: #1a202c;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .meta-value i {
        color: #4f46e5;
    }

    .section-title {
        font-size: 20px;
        font-weight: 700;
        color: #1a202c;
        margin-top: 30px;
        margin-bottom: 15px;
        border-left: 4px solid #4f46e5;
        padding-left: 12px;
    }

    .content-block {
        font-size: 16px;
        color: #4a5568;
        line-height: 1.8;
        margin-bottom: 25px;
    }

    .content-block ul {
        padding-left: 20px;
    }

    .content-block li {
        margin-bottom: 8px;
    }

    .btn-apply-now {
        background: linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%);
        color: #fff;
        font-weight: 600;
        font-size: 16px;
        padding: 14px 40px;
        border-radius: 12px;
        border: none;
        transition: all 0.3s;
        text-decoration: none;
        display: inline-block;
        box-shadow: 0 4px 15px rgba(79, 70, 229, 0.2);
    }

    .btn-apply-now:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(79, 70, 229, 0.35);
        color: #fff;
        text-decoration: none;
    }

    .skills-container {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 30px;
    }

    .skill-tag {
        background: rgba(79, 70, 229, 0.06);
        color: #4f46e5;
        border: 1px solid rgba(79, 70, 229, 0.12);
        font-size: 13px;
        font-weight: 500;
        padding: 6px 12px;
        border-radius: 8px;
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
</style>

<!-- Hero Details Banner -->
<div class="hero-section">
    <div class="container">
        <a href="{{ route('career.index') }}" class="back-link">
            <i class="fa fa-arrow-left"></i> Back to Openings
        </a>
        <div>
            <span class="badge-job-type">{{ $jobOpening->job_type }}</span>
            <span class="badge-dept">{{ $jobOpening->department->name ?? 'General' }}</span>
        </div>
        <h1 class="hero-title">{{ $jobOpening->title }}</h1>
    </div>
</div>

<div class="container">
    <div class="row">
        <div class="col-md-10 col-md-offset-1">
            <div class="details-card">
                
                <!-- Job Summary Meta Grid -->
                <div class="meta-box">
                    <div class="meta-grid">
                        <div>
                            <div class="meta-label">Location</div>
                            <div class="meta-value">
                                <i class="fa fa-map-marker"></i> {{ $jobOpening->location ?? 'Remote' }}
                            </div>
                        </div>
                        <div>
                            <div class="meta-label">Experience</div>
                            <div class="meta-value">
                                <i class="fa fa-briefcase"></i> {{ $jobOpening->experience_required ?? 'Not Specified' }}
                            </div>
                        </div>
                        @if($jobOpening->salary_range)
                        <div>
                            <div class="meta-label">Salary Range</div>
                            <div class="meta-value">
                                <i class="fa fa-money"></i> {{ $jobOpening->salary_range }}
                            </div>
                        </div>
                        @endif
                        <div>
                            <div class="meta-label">Positions</div>
                            <div class="meta-value">
                                <i class="fa fa-users"></i> {{ $jobOpening->no_of_positions }} Openings
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Job Description -->
                <div class="section-title">Job Description</div>
                <div class="content-block">
                    {!! $jobOpening->description !!}
                </div>

                <!-- Responsibilities -->
                @if($jobOpening->responsibilities)
                <div class="section-title">Key Responsibilities</div>
                <div class="content-block">
                    {!! nl2br(e($jobOpening->responsibilities)) !!}
                </div>
                @endif

                <!-- Qualifications -->
                @if($jobOpening->qualification)
                <div class="section-title">Qualifications & Requirements</div>
                <div class="content-block">
                    {!! nl2br(e($jobOpening->qualification)) !!}
                </div>
                @endif

                <!-- Skills Required -->
                @if($jobOpening->skills_required)
                <div class="section-title">Skills Required</div>
                <div class="skills-container">
                    @foreach(explode(',', $jobOpening->skills_required) as $skill)
                        @if(trim($skill))
                            <span class="skill-tag">{{ trim($skill) }}</span>
                        @endif
                    @endforeach
                </div>
                @endif

                <hr style="border-color: #edf2f7; margin: 40px 0 30px 0;">

                <!-- Actions -->
                <div class="text-center">
                    <a href="{{ route('career.apply', $jobOpening->id) }}" class="btn-apply-now">
                        Apply For This Position
                    </a>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection
