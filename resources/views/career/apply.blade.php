@extends('layouts.guest')
@section('title', 'Apply for ' . ($jobOpening->title ?? 'Job'))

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
        font-size: 32px;
        font-weight: 700;
        margin-top: 0;
        margin-bottom: 10px;
        letter-spacing: -0.5px;
        animation: fadeInUp 0.8s ease-out;
    }

    .hero-subtitle {
        font-size: 16px;
        font-weight: 300;
        opacity: 0.9;
        margin: 0;
        animation: fadeInUp 1s ease-out;
    }

    /* Form Container Card */
    .form-card {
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

    .section-divider {
        font-size: 18px;
        font-weight: 700;
        color: #1a202c;
        margin-top: 30px;
        margin-bottom: 20px;
        border-bottom: 2px solid #edf2f7;
        padding-bottom: 8px;
    }

    .form-group label {
        font-size: 14px;
        font-weight: 600;
        color: #4a5568;
        margin-bottom: 8px;
    }

    .form-control {
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        height: 46px;
        padding: 10px 15px;
        font-size: 14px;
        color: #2d3748;
        box-shadow: none;
        transition: all 0.3s;
    }

    .form-control:focus {
        border-color: #4f46e5;
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
    }

    textarea.form-control {
        height: auto;
    }

    .required-star {
        color: #e53e3e;
        margin-left: 2px;
    }

    .btn-submit {
        background: linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%);
        color: #fff;
        font-weight: 600;
        font-size: 16px;
        padding: 14px 40px;
        border-radius: 12px;
        border: none;
        transition: all 0.3s;
        width: 100%;
        margin-top: 20px;
        box-shadow: 0 4px 15px rgba(79, 70, 229, 0.2);
    }

    .btn-submit:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(79, 70, 229, 0.35);
        color: #fff;
    }

    .file-input-wrapper {
        border: 2px dashed #cbd5e0;
        border-radius: 12px;
        padding: 20px;
        text-align: center;
        background: #f7fafc;
        position: relative;
        cursor: pointer;
        transition: all 0.3s;
    }

    .file-input-wrapper:hover {
        border-color: #4f46e5;
        background: rgba(79, 70, 229, 0.02);
    }

    .file-input-wrapper i {
        color: #718096;
        margin-bottom: 10px;
        transition: color 0.3s;
    }

    .file-input-wrapper:hover i {
        color: #4f46e5;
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
        <a href="{{ route('career.show', $jobOpening->id) }}" class="back-link">
            <i class="fa fa-arrow-left"></i> Back to Job Details
        </a>
        <h1 class="hero-title">Apply for {{ $jobOpening->title }}</h1>
        <p class="hero-subtitle">Please complete the form below to submit your application.</p>
    </div>
</div>

<div class="container">
    <div class="row">
        <div class="col-md-8 col-md-offset-2">
            <div class="form-card">
                
                @if(session('success'))
                    <div class="alert alert-success" style="border-radius: 10px;">
                        <i class="fa fa-check-circle"></i> {{ session('success') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger" style="border-radius: 10px;">
                        <ul style="margin: 0; padding-left: 20px;">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('career.store', $jobOpening->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    
                    <div class="section-divider" style="margin-top: 0;">Personal Information</div>

                    <div class="row" style="margin-bottom: 15px;">
                        <div class="col-md-6 form-group">
                            <label>First Name <span class="required-star">*</span></label>
                            <input type="text" name="first_name" class="form-control" placeholder="John" value="{{ old('first_name') }}" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Last Name <span class="required-star">*</span></label>
                            <input type="text" name="last_name" class="form-control" placeholder="Doe" value="{{ old('last_name') }}" required>
                        </div>
                    </div>

                    <div class="row" style="margin-bottom: 15px;">
                        <div class="col-md-6 form-group">
                            <label>Email Address <span class="required-star">*</span></label>
                            <input type="email" name="email" class="form-control" placeholder="john.doe@example.com" value="{{ old('email') }}" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Mobile Number <span class="required-star">*</span></label>
                            <input type="text" name="mobile" class="form-control" placeholder="9876543210" value="{{ old('mobile') }}" required>
                        </div>
                    </div>

                    <div class="section-divider">Professional Details</div>

                    <div class="row" style="margin-bottom: 15px;">
                        <div class="col-md-6 form-group">
                            <label>Current Location</label>
                            <input type="text" name="current_location" class="form-control" placeholder="e.g. Noida, Delhi" value="{{ old('current_location') }}">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Total Experience (Years) <span class="required-star">*</span></label>
                            <input type="number" step="0.1" min="0" name="total_experience" class="form-control" placeholder="e.g. 2.5" value="{{ old('total_experience') }}" required>
                        </div>
                    </div>

                    <div class="row" style="margin-bottom: 15px;">
                        <div class="col-md-4 form-group">
                            <label>Current Company</label>
                            <input type="text" name="current_company" class="form-control" placeholder="Company Name" value="{{ old('current_company') }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Current Salary (Annual)</label>
                            <input type="text" name="current_salary" class="form-control" placeholder="e.g. 5,00,000" value="{{ old('current_salary') }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Expected Salary (Annual)</label>
                            <input type="text" name="expected_salary" class="form-control" placeholder="e.g. 7,00,000" value="{{ old('expected_salary') }}">
                        </div>
                    </div>

                    <div class="row" style="margin-bottom: 15px;">
                        <div class="col-md-6 form-group">
                            <label>Notice Period</label>
                            <select name="notice_period" class="form-control">
                                <option value="Immediate" {{ old('notice_period') == 'Immediate' ? 'selected' : '' }}>Immediate</option>
                                <option value="15 Days" {{ old('notice_period') == '15 Days' ? 'selected' : '' }}>15 Days</option>
                                <option value="30 Days" {{ old('notice_period') == '30 Days' ? 'selected' : '' }}>30 Days</option>
                                <option value="60 Days" {{ old('notice_period') == '60 Days' ? 'selected' : '' }}>60 Days</option>
                                <option value="90 Days" {{ old('notice_period') == '90 Days' ? 'selected' : '' }}>90 Days</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Key Skills (Comma separated)</label>
                            <input type="text" name="skills" class="form-control" placeholder="PHP, Laravel, Git" value="{{ old('skills') }}">
                        </div>
                    </div>

                    <div class="row" style="margin-bottom: 15px;">
                        <div class="col-md-6 form-group">
                            <label>LinkedIn URL</label>
                            <input type="url" name="linkedin_url" class="form-control" placeholder="https://linkedin.com/in/username" value="{{ old('linkedin_url') }}">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Portfolio / Github URL</label>
                            <input type="url" name="portfolio_url" class="form-control" placeholder="https://github.com/username" value="{{ old('portfolio_url') }}">
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 20px;">
                        <label>Cover Letter</label>
                        <textarea name="cover_letter" class="form-control" rows="4" placeholder="Tell us why you're a great fit for this role...">{{ old('cover_letter') }}</textarea>
                    </div>

                    <div class="form-group" style="margin-bottom: 30px;">
                        <label>Upload Resume (PDF, DOC, DOCX) <span class="required-star">*</span></label>
                        <div class="file-input-wrapper" onclick="document.getElementById('resume-file').click();">
                            <i class="fa fa-cloud-upload fa-3x"></i>
                            <p style="margin: 5px 0 0 0; font-weight: 500;">Click to upload your resume</p>
                            <p style="font-size: 12px; color: #a0aec0; margin: 2px 0 0 0;">Max file size: 5 MB</p>
                            <input type="file" id="resume-file" name="resume" style="display: none;" accept=".pdf,.doc,.docx" required onchange="updateFileName(this);">
                            <span id="file-name-display" style="display: block; margin-top: 10px; font-weight: 600; color: #4f46e5;"></span>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit">Submit Application</button>
                </form>

            </div>
        </div>
    </div>
</div>

<script>
    function updateFileName(input) {
        var fileName = input.files[0] ? input.files[0].name : '';
        document.getElementById('file-name-display').innerText = fileName ? 'Selected: ' + fileName : '';
    }
</script>
@endsection
