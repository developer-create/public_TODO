@extends('layouts.app')
@section('title', 'Company Policies')

@section('content')
@include('essentials::layouts.nav_hrm')
@php
    $policyLogoDataUri = '';
    $companySignDataUri = '';
    $logoCandidates = [
        'https://akalptechnomediasolutions.com/checkin/public/img/Akalp-Png-2-e1774258833177.webp',
        'C:\\Users\\Akalp\\Downloads\\Akalp-Png-2-e1774258833177.webp',
        public_path('images/logo-akalp.svg'),
    ];
    foreach ($logoCandidates as $logoPath) {
        if (!empty($logoPath)) {
            $isUrl = filter_var($logoPath, FILTER_VALIDATE_URL);
            if ($isUrl || file_exists($logoPath)) {
                $ext = strtolower(pathinfo($logoPath, PATHINFO_EXTENSION));
                $mime = $ext === 'webp' ? 'image/webp' : ($ext === 'svg' ? 'image/svg+xml' : 'image/png');
                $content = @file_get_contents($logoPath);
                if ($content !== false) {
                    $policyLogoDataUri = 'data:' . $mime . ';base64,' . base64_encode($content);
                    break;
                }
            }
        }
    }
    $companySignCandidates = [
        public_path('img/photo_6228677124919332429_x-removebg-preview.png'),
        'https://akalptechnomediasolutions.com/checkin/public/img/photo_6228677124919332429_x-removebg-preview.png',
    ];
    foreach ($companySignCandidates as $companySignPath) {
        if (!empty($companySignPath)) {
            if (filter_var($companySignPath, FILTER_VALIDATE_URL) || file_exists($companySignPath)) {
                $signContent = @file_get_contents($companySignPath);
                if ($signContent !== false) {
                    $companySignDataUri = 'data:image/png;base64,' . base64_encode($signContent);
                    break;
                }
            }
        }
    }
@endphp

<style>
    .policy-pages-container {
        display: grid;
        grid-template-columns: 1fr;
        gap: 20px;
        max-width: 900px;
        margin: 0 auto;
    }
    
    .policy-page-header-section {
        background: white;
        padding: 20px 40px;
        border-bottom: 3px solid #8B1538;
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 0;
    }
    
    .policy-page-logo {
        display: flex;
        align-items: center;
        gap: 15px;
    }
    
    .policy-page-logo img {
        max-width: 100px;
        height: auto;
    }
    
    .policy-page-logo-text {
        font-size: 20px;
        font-weight: bold;
        color: #8B1538;
        display: block;
        width: 120px;
        height: 60px;
        @if(!empty($policyLogoDataUri))
        background-image: url('{{ $policyLogoDataUri }}');
        background-repeat: no-repeat;
        background-position: center left;
        background-size: contain;
        color: transparent !important;
        font-size: 0 !important;
        text-indent: -9999px;
        overflow: hidden;
        @endif
    }
    
    .policy-page-contact {
        text-align: right;
        font-size: 10px;
        color: #555;
        line-height: 1.6;
            text-align-last: start;
    }
    
    .policy-page-contact p {
        margin: 2px 0;
        padding: 0;
    }
    
    .policy-page-contact img {
        width: 12px;
        height: 12px;
        margin-right: 4px;
        vertical-align: middle;
    }
    
    .policy-page-footer-section {
        background: #8B1538;
        color: white;
        padding: 12px 40px;
        text-align: center;
        font-size: 10px;
        line-height: 1.4;
        margin-top: 0;
    }
    
    .policy-page-footer-section p {
        margin: 2px 0;
        padding: 0;
    }
    
    .policy-page-footer-icon {
        margin-right: 5px;
    }
    
    .policy-page {
        background: white;
        border: 1px solid #ddd;
        padding: 40px;
        min-height: 600px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        page-break-after: always;
        position: relative;
    }
    
    .policy-page:first-of-type {
        border-top: none;
    }
    
    .policy-page-header {
        text-align: center;
        margin-bottom: 30px;
        padding-bottom: 15px;
        border-bottom: 2px solid #8B1538;
    }
    
    .policy-page-header h2 {
        color: #8B1538;
        margin: 0;
        font-size: 24px;
    }
    
    .policy-page-number {
        position: absolute;
        bottom: 20px;
        right: 40px;
        color: #999;
        font-size: 12px;
    }
    
    .policy-content-section {
        font-size: 14px;
        line-height: 1.8;
        color: #333;
        margin-bottom: 30px;
    }
    
    .policy-content-section h3 {
        color: #8B1538;
        margin-top: 20px;
        margin-bottom: 10px;
        font-size: 16px;
    }
    
    .policy-content-section ul {
        margin-left: 20px;
        margin-bottom: 15px;
    }
    
    .policy-content-section li {
        margin-bottom: 8px;
    }
    
    .acknowledgement-box {
        background: #f5f5f5;
        border-left: 4px solid #8B1538;
        padding: 15px;
        margin-top: 30px;
        border-radius: 3px;
    }
    
    .acknowledgement-box label {
        font-weight: 600;
        color: #8B1538;
        margin: 0;
        cursor: pointer;
        display: flex;
        align-items: center;
    }
    
    .acknowledgement-box input[type="checkbox"] {
        margin-right: 10px;
        width: 18px;
        height: 18px;
        cursor: pointer;
    }
    
    .signature-section-final {
        margin-top: 50px;
        padding-top: 30px;
        border-top: 2px solid #8B1538;
    }
    
    .signature-section-final h3 {
        color: #8B1538;
        text-align: center;
        margin-bottom: 30px;
    }
    
    .signature-boxes {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 40px;
        margin-top: 40px;
    }
    
    .signature-box {
        text-align: center;
    }
    
    .signature-box p {
        font-weight: 600;
        margin-bottom: 20px;
        color: #8B1538;
    }
    .company-signatory-image {
        max-width: 160px;
        max-height: 80px;
        width: auto;
        height: auto;
        display: block;
        margin: 0 auto 8px auto;
    }
    
    .signature-line {
        border-top: 1px solid #333;
        margin: 60px 0 10px 0;
        height: 0;
    }
    
    .signature-name {
        font-size: 14px;
        font-weight: 600;
        margin-top: 10px;
    }
    
    .signature-date {
        font-size: 12px;
        color: #666;
        margin-top: 5px;
    }
    
    .signature-upload-area {
        margin-top: 20px;
        padding: 15px;
        background: #f9f9f9;
        border: 1px dashed #ddd;
        border-radius: 3px;
        text-align: center;
        min-height: 80px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .signature-upload-area img {
        max-width: 150px;
        max-height: 80px;
        border: 1px solid #ddd;
        padding: 5px;
    }
    
    .signature-upload-input {
        display: none;
    }
    
    .upload-btn {
        background: #8B1538;
        color: white;
        padding: 8px 15px;
        border: none;
        border-radius: 3px;
        cursor: pointer;
        font-size: 12px;
        margin-top: 10px;
    }
    
    .upload-btn:hover {
        background: #6b0f2a;
    }
    
    @media print {
        .policy-page {
            page-break-after: always;
            box-shadow: none;
            border: none;
        }
    }

    /* Keep official letterhead policy documents crisp & readable in Dark Mode */
    html.akalp-dark .policy-pages-container .policy-page,
    html.akalp-dark .policy-pages-container .policy-page-header-section,
    html.akalp-dark #policy_display .policy-content {
        background: #ffffff !important;
        color: #1e293b !important;
    }

    html.akalp-dark .policy-pages-container .policy-page {
        border: 1px solid #334155 !important;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.45) !important;
    }

    html.akalp-dark .policy-pages-container .policy-page p,
    html.akalp-dark .policy-pages-container .policy-page li,
    html.akalp-dark .policy-pages-container .policy-page span:not(.policy-page-logo-text),
    html.akalp-dark .policy-pages-container .policy-page div,
    html.akalp-dark .policy-pages-container .policy-page strong,
    html.akalp-dark .policy-pages-container .policy-page b,
    html.akalp-dark .policy-pages-container .policy-page small,
    html.akalp-dark .policy-pages-container .policy-page label,
    html.akalp-dark #policy_display .policy-content p,
    html.akalp-dark #policy_display .policy-content li,
    html.akalp-dark #policy_display .policy-content span,
    html.akalp-dark #policy_display .policy-content strong,
    html.akalp-dark #policy_display .policy-content b {
        color: #1e293b !important;
    }

    html.akalp-dark .policy-pages-container .policy-page-contact,
    html.akalp-dark .policy-pages-container .policy-page-contact p,
    html.akalp-dark .policy-pages-container .policy-page-contact span,
    html.akalp-dark .policy-pages-container .policy-page-contact a {
        color: #334155 !important;
    }

    html.akalp-dark .policy-pages-container .policy-page h1,
    html.akalp-dark .policy-pages-container .policy-page h2,
    html.akalp-dark .policy-pages-container .policy-page h3,
    html.akalp-dark .policy-pages-container .policy-page h4,
    html.akalp-dark .policy-pages-container .policy-page-header h2,
    html.akalp-dark .policy-pages-container .policy-content-section h3,
    html.akalp-dark .policy-pages-container .signature-section-final h3,
    html.akalp-dark .policy-pages-container .signature-box p,
    html.akalp-dark .policy-pages-container .acknowledgement-box label,
    html.akalp-dark #policy_display .policy-content h1,
    html.akalp-dark #policy_display .policy-content h2,
    html.akalp-dark #policy_display .policy-content h3,
    html.akalp-dark #policy_display .policy-content h4 {
        color: #8B1538 !important;
    }

    html.akalp-dark .policy-pages-container .policy-page table,
    html.akalp-dark #policy_display .policy-content table {
        background: #ffffff !important;
        color: #1e293b !important;
        border-color: #cbd5e1 !important;
    }

    html.akalp-dark .policy-pages-container .policy-page table th,
    html.akalp-dark #policy_display .policy-content table th {
        background: #f1f5f9 !important;
        color: #0f172a !important;
        border-color: #cbd5e1 !important;
    }

    html.akalp-dark .policy-pages-container .policy-page table td,
    html.akalp-dark #policy_display .policy-content table td {
        background: #ffffff !important;
        color: #1e293b !important;
        border-color: #cbd5e1 !important;
    }

    html.akalp-dark .policy-pages-container .acknowledgement-box,
    html.akalp-dark .policy-pages-container .signature-upload-area {
        background: #f8fafc !important;
        border-color: #cbd5e1 !important;
        color: #1e293b !important;
    }

    html.akalp-dark .policy-pages-container .signature-date,
    html.akalp-dark .policy-pages-container .policy-page-number {
        color: #475569 !important;
    }

    /* Keep Edit Policy WYSIWYG editor crisp dark ink on white paper in Dark Mode */
    html.akalp-dark #edit_policy_wysiwyg,
    html.akalp-dark #edit_policy_wysiwyg p,
    html.akalp-dark #edit_policy_wysiwyg li,
    html.akalp-dark #edit_policy_wysiwyg span,
    html.akalp-dark #edit_policy_wysiwyg div,
    html.akalp-dark #edit_policy_wysiwyg strong,
    html.akalp-dark #edit_policy_wysiwyg b,
    html.akalp-dark #edit_policy_wysiwyg td,
    html.akalp-dark #edit_policy_wysiwyg th {
        color: #1e293b !important;
    }
    html.akalp-dark #edit_policy_wysiwyg h1,
    html.akalp-dark #edit_policy_wysiwyg h2,
    html.akalp-dark #edit_policy_wysiwyg h3,
    html.akalp-dark #edit_policy_wysiwyg h4 {
        color: #8B1538 !important;
    }
    html.akalp-dark #edit_policy_wysiwyg table,
    html.akalp-dark #edit_policy_wysiwyg td,
    html.akalp-dark #edit_policy_wysiwyg th {
        background: #ffffff !important;
        border-color: #cbd5e1 !important;
    }

    html.akalp-dark .policy-pages-container .policy-page-footer-section,
    html.akalp-dark .policy-pages-container .policy-page-footer-section p,
    html.akalp-dark .policy-pages-container .policy-page-footer-section span {
        background: #8B1538 !important;
        color: #ffffff !important;
    }

    html.akalp-dark .policy-pages-container .policy-page-logo-text {
        color: transparent !important;
    }
</style>

<!-- Content Header (Page header) -->
<section class="content-header">
    <h1>Company Policies</h1>
</section>

<!-- Main content -->
<section class="content">
    <!-- User-Specific Policy Section -->
    <div class="row">
        <div class="col-md-12">
            <div class="box box-success">
                <div class="box-header with-border">
                    <h3 class="box-title"><i class="fa fa-user"></i> User-Specific Policy Management</h3>
                </div>
                <div class="box-body">
                    
                    <div class="row mb-3" style="margin-bottom: 20px;">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Select User <span class="text-danger">*</span></label>
                                <select id="user_filter" class="form-control select2" required>
                                    <option value="">-- Select User --</option>
                                    @foreach($users as $id => $name)
                                        <option value="{{ $id }}" @if($id == auth()->user()->id) selected @endif>{{ $name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Select Policy <span class="text-danger">*</span></label>
                                <select id="policy_filter" class="form-control" required>
                                    <option value="">-- Select Policy --</option>
                                    <option value="company_policy">Company Policy</option>
                                    <option value="leave_policy">Leave Policy</option>
                                    <option value="posh_policy">POSH Policy</option>
                                    <option value="internship_policy">Internship Policy</option>
                                    <option value="nda_policy">NDA Policy</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>&nbsp;</label><br>
                                <!-- <button type="button" id="view_policy_btn" class="btn btn-primary">
                                    <i class="fa fa-eye"></i> View Policy
                                </button> -->
                                <button type="button" id="download_pdf_btn" class="btn btn-success">
                                    <i class="fa fa-download"></i> Download PDF
                                </button>
                            </div>
                        </div>
                    </div>

                  
                    <div id="policy_display" style="display: none;">
                        <div class="policy-header">
                            <h2 id="policy_title"></h2>
                            <div class="clearfix"></div>
                        </div>
                        <div class="policy-content" id="policy_content_area">
                          
                        </div>

                       
                        <div class="signature-section" style="margin-top: 50px; padding: 20px; border-top: 2px solid #8B1538;">
                            <h3 style="color: #8B1538; margin-bottom: 20px;">Employee Acknowledgment</h3>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Upload Signature <span class="text-danger">*</span></label>
                                        <input type="file" id="signature_upload" class="form-control" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
                                        <small class="text-muted">Upload your signature image (JPG, JPEG, PNG — Max 2MB)</small>
                                    </div>
                                    <div id="signature_preview" style="margin-top: 10px; display: none;">
                                        <img id="signature_img" src="" style="max-width: 200px; max-height: 100px; border: 1px solid #ddd; padding: 5px;">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Upload Photo <span class="text-danger">*</span></label>
                                        <input type="file" id="photo_upload" class="form-control" accept="image/*">
                                        <small class="text-muted">Upload your profile photo (JPG, PNG)</small>
                                    </div>
                                    <div id="photo_preview" style="margin-top: 10px; display: none;">
                                        <img id="photo_img" src="" style="max-width: 200px; max-height: 150px; border: 1px solid #ddd; padding: 5px;">
                                    </div>
                                </div>
                            </div>

                            <div class="row" style="margin-top: 20px;">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Date</label>
                                        <input type="text" id="signature_date" class="form-control" value="{{ date('d-m-Y') }}" readonly>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Employee Name</label>
                                        <input type="text" id="employee_name" class="form-control" readonly>
                                    </div>
                                </div>
                            </div>

                            <div class="row" style="margin-top: 20px;">
                                <div class="col-md-12">
                                    <button type="button" id="save_signature_btn" class="btn btn-success">
                                        <i class="fa fa-save"></i> Save Signature & Photo
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- All Policies Section -->
    <div class="row">
        <div class="col-md-12">
            <div class="box box-primary">
                <div class="box-header with-border" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
                    <h3 class="box-title"><i class="fa fa-book"></i> All Company Policies</h3>
                    @if(!empty($can_edit_policy))
                        <button type="button" id="open_edit_policy_modal_btn" class="btn btn-primary btn-sm">
                            <i class="fa fa-edit"></i> Edit Policy
                        </button>
                    @endif
                </div>
                <div class="box-body">
                    <!-- User Selection -->
                    <div class="row mb-3" style="margin-bottom: 20px;">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Select User <span class="text-danger">*</span></label>
                                <select id="user_filter_policies" class="form-control select2" required>
                                    <option value="">-- Select User --</option>
                                    @foreach($users as $id => $name)
                                        <option value="{{ $id }}" @if($id == auth()->user()->id) selected @endif>{{ $name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Tabs for Policy Types -->
                    <div class="nav-tabs-custom">
                        <ul class="nav nav-tabs">
                            <li class="active"><a href="#company_policy_tab" data-toggle="tab" data-policy="company_policy">Company Policy</a></li>
                            <li><a href="#leave_policy_tab" data-toggle="tab" data-policy="leave_policy">Leave Policy</a></li>
                            <li><a href="#posh_policy_tab" data-toggle="tab" data-policy="posh_policy">POSH Policy</a></li>
                            <li><a href="#internship_policy_tab" data-toggle="tab" data-policy="internship_policy">Internship Policy</a></li>
                            <li><a href="#nda_policy_tab" data-toggle="tab" data-policy="nda_policy">NDA Policy</a></li>
                        </ul>
                        <div class="tab-content">
                            <!-- Company Policy Tab -->
                            <div class="tab-pane active" id="company_policy_tab">
                                <div class="policy-pages-container">
                                    @php
                                        $pages = \Modules\Essentials\Entities\PolicyTemplates::getTemplatePages('company_policy');
                                        $totalPages = count($pages);
                                    @endphp
                                    
                                    @foreach($pages as $pageIndex => $pageContent)
                                        <div class="policy-page">
                                            <!-- Header on every page -->
                                            <div class="policy-page-header-section">
                                                <div class="policy-page-logo">
                                                    @php
                                                        $svgPath = public_path('images/logo-akalp.svg');
                                                        $svgBase64 = null;
                                                        if(file_exists($svgPath)) {
                                                            $svgContent = file_get_contents($svgPath);
                                                            $svgBase64 = 'data:image/svg+xml;base64,' . base64_encode($svgContent);
                                                        }
                                                    @endphp
                                                    @if($svgBase64)
                                                        <img src="{{ $svgBase64 }}" alt="AKALP Logo">
                                                    @else
                                                        <span class="policy-page-logo-text">AKALP</span>
                                                    @endif
                                                </div>
                                                <div class="policy-page-contact">
                                                    <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48Y2lyY2xlIGN4PSIxMiIgY3k9IjEyIiByPSIxMCIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjIiLz48cGF0aCBkPSJNMTIgNlYxMkwxNiAxNCIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjEuNSIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIi8+PC9zdmc+" alt="web"> www.akalptechnomediasolutions.com</p>
                                                    <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB4PSIyIiB5PSI0IiB3aWR0aD0iMjAiIGhlaWdodD0iMTYiIHJ4PSIyIiBzdHJva2U9IiM4QjE1MzgiIHN0cm9rZS13aWR0aD0iMiIvPjxwYXRoIGQ9Ik0yIDZMMTIgMTNMMjIgNiIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjIiIHN0cm9rZS1saW5lY2FwPSJyb3VuZCIgc3Ryb2tlLWxpbmVqb2luPSJyb3VuZCIvPjwvc3ZnPg==" alt="email"> akalptechnomediasolutions@gmail.com</p>
                                                    <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cGF0aCBkPSJNMyA5QzMgNS4xMzQwMSA2LjEzNDAxIDIgMTAgMkMxMy44NjYgMiAxNyA1LjEzNDAxIDE3IDlDMTcgMTQgMTAgMjIgMTAgMjJTMyAxNCAzIDlaIiBzdHJva2U9IiM4QjE1MzgiIHN0cm9rZS13aWR0aD0iMiIvPjxjaXJjbGUgY3g9IjEwIiBjeT0iOSIgcj0iMiIgZmlsbD0iIzhCMTUzOCIvPjwvc3ZnPg==" alt="phone"> +91 8085504485, +91 9826068413</p>
                                                </div>
                                            </div>
                                            
                                            <div class="policy-content-section">
                                                {!! $pageContent !!}
                                            </div>
                                            
                                            <!-- Acknowledgement on every page -->
                                            <div class="acknowledgement-box">
                                                <label>
                                                    <input type="checkbox" class="policy-acknowledgement" data-policy="company_policy">
                                                    I acknowledge that I have read this section of the Company Policy
                                                </label>
                                            </div>
                                            
                                            <div class="policy-page-number">Page {{ $pageIndex + 1 }} of {{ $totalPages }}</div>
                                            
                                            <!-- Footer -->
                                            <div class="policy-page-footer-section">
                                                <p><span class="policy-page-footer-icon">📍</span> Address: 3rd Floor B5-B6 Platinum Plaza, Near Mata Mandir, Bhopal</p>
                                                <p>This is an official document. Generated on {{ now()->format('d-m-Y H:i:s') }}</p>
                                            </div>
                                        </div>
                                    @endforeach
                                    
                                    <!-- Last Page - Signature -->
                                    <div class="policy-page">
                                        <!-- Header on final page -->
                                        <div class="policy-page-header-section">
                                            <div class="policy-page-logo">
                                                @php
                                                    $svgPath = public_path('images/logo-akalp.svg');
                                                    $svgBase64 = null;
                                                    if(file_exists($svgPath)) {
                                                        $svgContent = file_get_contents($svgPath);
                                                        $svgBase64 = 'data:image/svg+xml;base64,' . base64_encode($svgContent);
                                                    }
                                                @endphp
                                                @if($svgBase64)
                                                    <img src="{{ $svgBase64 }}" alt="AKALP Logo">
                                                @else
                                                    <span class="policy-page-logo-text">AKALP</span>
                                                @endif
                                            </div>
                                            <div class="policy-page-contact">
                                                <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48Y2lyY2xlIGN4PSIxMiIgY3k9IjEyIiByPSIxMCIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjIiLz48cGF0aCBkPSJNMTIgNlYxMkwxNiAxNCIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjEuNSIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIi8+PC9zdmc+" alt="web"> www.akalptechnomediasolutions.com</p>
                                                <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB4PSIyIiB5PSI0IiB3aWR0aD0iMjAiIGhlaWdodD0iMTYiIHJ4PSIyIiBzdHJva2U9IiM4QjE1MzgiIHN0cm9rZS13aWR0aD0iMiIvPjxwYXRoIGQ9Ik0yIDZMMTIgMTNMMjIgNiIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjIiIHN0cm9rZS1saW5lY2FwPSJyb3VuZCIgc3Ryb2tlLWxpbmVqb2luPSJyb3VuZCIvPjwvc3ZnPg==" alt="email"> akalptechnomediasolutions@gmail.com</p>
                                                <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cGF0aCBkPSJNMyA5QzMgNS4xMzQwMSA2LjEzNDAxIDIgMTAgMkMxMy44NjYgMiAxNyA1LjEzNDAxIDE3IDlDMTcgMTQgMTAgMjIgMTAgMjJTMyAxNCAzIDlaIiBzdHJva2U9IiM4QjE1MzgiIHN0cm9rZS13aWR0aD0iMiIvPjxjaXJjbGUgY3g9IjEwIiBjeT0iOSIgcj0iMiIgZmlsbD0iIzhCMTUzOCIvPjwvc3ZnPg==" alt="phone"> +91 8085504485, +91 9826068413</p>
                                            </div>
                                        </div>
                                        
                                        <div class="policy-page-header">
                                            <h2>Employee Acknowledgment & Signature</h2>
                                        </div>
                                        
                                        <div class="signature-section-final">
                                            <h3>Signatures</h3>
                                            <div class="signature-boxes">
                                                <div class="signature-box">
                                                    <p>Employee Signature</p>
                                                    <div class="signature-upload-area" id="signature_upload_company_policy">
                                                        <div style="text-align: center;">
                                                            <input type="file" class="signature-upload-input signature-file-input" data-policy="company_policy" accept="image/*" style="display: none;">
                                                            <button type="button" class="upload-btn" onclick="$('.signature-file-input[data-policy=\'company_policy\']').click();" style="display: block;">
                                                                Upload Signature
                                                            </button>
                                                            <img class="signature-preview-img" data-policy="company_policy" src="" style="display: none; max-width: 150px; max-height: 80px; border: 1px solid #ddd; padding: 5px;">
                                                        </div>
                                                    </div>
                                                    <div class="signature-line"></div>
                                                    <div class="signature-name" id="employee_name_company_policy">Employee Name</div>
                                                    <div class="signature-date" id="signature_date_company_policy">Date: ___________</div>
                                                </div>
                                                
                                                <div class="signature-box">
                                                    <p>Company Representative</p>
                                                    @if(!empty($companySignDataUri))
                                                        <img src="{{ $companySignDataUri }}" alt="Authorized Signatory" class="company-signatory-image">
                                                    @else
                                                        <div style="height: 80px;"></div>
                                                    @endif
                                                    <div class="signature-line"></div>
                                                    <div class="signature-name">Authorized Signatory</div>
                                                    <div class="signature-date">Date: ___________</div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="policy-page-number">Page {{ $totalPages + 1 }} (Final)</div>
                                        
                                        <!-- Footer -->
                                        <div class="policy-page-footer-section">
                                            <p><span class="policy-page-footer-icon">📍</span> Address: 3rd Floor B5-B6 Platinum Plaza, Near Mata Mandir, Bhopal</p>
                                            <p>This is an official document. Generated on {{ now()->format('d-m-Y H:i:s') }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Leave Policy Tab -->
                            <div class="tab-pane" id="leave_policy_tab">
                                <div class="policy-pages-container">
                                    @php
                                        $pages = \Modules\Essentials\Entities\PolicyTemplates::getTemplatePages('leave_policy');
                                        $totalPages = count($pages);
                                    @endphp
                                    
                                    @foreach($pages as $pageIndex => $pageContent)
                                        <div class="policy-page">
                                            <!-- Header on every page -->
                                            <div class="policy-page-header-section">
                                                <div class="policy-page-logo">
                                                    @php
                                                        $svgPath = public_path('images/logo-akalp.svg');
                                                        $svgBase64 = null;
                                                        if(file_exists($svgPath)) {
                                                            $svgContent = file_get_contents($svgPath);
                                                            $svgBase64 = 'data:image/svg+xml;base64,' . base64_encode($svgContent);
                                                        }
                                                    @endphp
                                                    @if($svgBase64)
                                                        <img src="{{ $svgBase64 }}" alt="AKALP Logo">
                                                    @else
                                                        <span class="policy-page-logo-text">AKALP</span>
                                                    @endif
                                                </div>
                                                <div class="policy-page-contact">
                                                    <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48Y2lyY2xlIGN4PSIxMiIgY3k9IjEyIiByPSIxMCIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjIiLz48cGF0aCBkPSJNMTIgNlYxMkwxNiAxNCIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjEuNSIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIi8+PC9zdmc+" alt="web"> www.akalptechnomediasolutions.com</p>
                                                    <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB4PSIyIiB5PSI0IiB3aWR0aD0iMjAiIGhlaWdodD0iMTYiIHJ4PSIyIiBzdHJva2U9IiM4QjE1MzgiIHN0cm9rZS13aWR0aD0iMiIvPjxwYXRoIGQ9Ik0yIDZMMTIgMTNMMjIgNiIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjIiIHN0cm9rZS1saW5lY2FwPSJyb3VuZCIgc3Ryb2tlLWxpbmVqb2luPSJyb3VuZCIvPjwvc3ZnPg==" alt="email"> akalptechnomediasolutions@gmail.com</p>
                                                    <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cGF0aCBkPSJNMyA5QzMgNS4xMzQwMSA2LjEzNDAxIDIgMTAgMkMxMy44NjYgMiAxNyA1LjEzNDAxIDE3IDlDMTcgMTQgMTAgMjIgMTAgMjJTMyAxNCAzIDlaIiBzdHJva2U9IiM4QjE1MzgiIHN0cm9rZS13aWR0aD0iMiIvPjxjaXJjbGUgY3g9IjEwIiBjeT0iOSIgcj0iMiIgZmlsbD0iIzhCMTUzOCIvPjwvc3ZnPg==" alt="phone"> +91 8085504485, +91 9826068413</p>
                                                </div>
                                            </div>
                                            
                                            <div class="policy-content-section">
                                                {!! $pageContent !!}
                                            </div>
                                            
                                            <!-- Acknowledgement on every page -->
                                            <div class="acknowledgement-box">
                                                <label>
                                                    <input type="checkbox" class="policy-acknowledgement" data-policy="leave_policy">
                                                    I acknowledge that I have read this section of the Leave Policy
                                                </label>
                                            </div>
                                            
                                            <div class="policy-page-number">Page {{ $pageIndex + 1 }} of {{ $totalPages }}</div>
                                            
                                            <!-- Footer -->
                                            <div class="policy-page-footer-section">
                                                <p><span class="policy-page-footer-icon">📍</span> Address: 3rd Floor B5-B6 Platinum Plaza, Near Mata Mandir, Bhopal</p>
                                                <p>This is an official document. Generated on {{ now()->format('d-m-Y H:i:s') }}</p>
                                            </div>
                                        </div>
                                    @endforeach
                                    
                                    <!-- Last Page - Signature -->
                                    <div class="policy-page">
                                        <!-- Header on final page -->
                                        <div class="policy-page-header-section">
                                            <div class="policy-page-logo">
                                                @php
                                                    $svgPath = public_path('images/logo-akalp.svg');
                                                    $svgBase64 = null;
                                                    if(file_exists($svgPath)) {
                                                        $svgContent = file_get_contents($svgPath);
                                                        $svgBase64 = 'data:image/svg+xml;base64,' . base64_encode($svgContent);
                                                    }
                                                @endphp
                                                @if($svgBase64)
                                                    <img src="{{ $svgBase64 }}" alt="AKALP Logo">
                                                @else
                                                    <span class="policy-page-logo-text">AKALP</span>
                                                @endif
                                            </div>
                                            <div class="policy-page-contact">
                                                <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48Y2lyY2xlIGN4PSIxMiIgY3k9IjEyIiByPSIxMCIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjIiLz48cGF0aCBkPSJNMTIgNlYxMkwxNiAxNCIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjEuNSIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIi8+PC9zdmc+" alt="web"> www.akalptechnomediasolutions.com</p>
                                                <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB4PSIyIiB5PSI0IiB3aWR0aD0iMjAiIGhlaWdodD0iMTYiIHJ4PSIyIiBzdHJva2U9IiM4QjE1MzgiIHN0cm9rZS13aWR0aD0iMiIvPjxwYXRoIGQ9Ik0yIDZMMTIgMTNMMjIgNiIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjIiIHN0cm9rZS1saW5lY2FwPSJyb3VuZCIgc3Ryb2tlLWxpbmVqb2luPSJyb3VuZCIvPjwvc3ZnPg==" alt="email"> akalptechnomediasolutions@gmail.com</p>
                                                <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cGF0aCBkPSJNMyA5QzMgNS4xMzQwMSA2LjEzNDAxIDIgMTAgMkMxMy44NjYgMiAxNyA1LjEzNDAxIDE3IDlDMTcgMTQgMTAgMjIgMTAgMjJTMyAxNCAzIDlaIiBzdHJva2U9IiM4QjE1MzgiIHN0cm9rZS13aWR0aD0iMiIvPjxjaXJjbGUgY3g9IjEwIiBjeT0iOSIgcj0iMiIgZmlsbD0iIzhCMTUzOCIvPjwvc3ZnPg==" alt="phone"> +91 8085504485, +91 9826068413</p>
                                            </div>
                                        </div>
                                        
                                        <div class="policy-page-header">
                                            <h2>Employee Acknowledgment & Signature</h2>
                                        </div>
                                        
                                        <div class="acknowledgement-box" style="margin-top: 40px;">
                                            <p style="margin: 0 0 15px 0; font-weight: 600; color: #8B1538;">
                                                By signing below, I confirm that:
                                            </p>
                                            <ul style="margin: 0; padding-left: 20px;">
                                                <li>I have read and understood all sections of the Leave Policy</li>
                                                <li>I agree to comply with all terms and conditions</li>
                                                <li>I understand the consequences of non-compliance</li>
                                            </ul>
                                        </div>
                                        
                                        <div class="signature-section-final">
                                            <h3>Signatures</h3>
                                            <div class="signature-boxes">
                                                <div class="signature-box">
                                                    <p>Employee Signature</p>
                                                    <div class="signature-upload-area" id="signature_upload_leave_policy">
                                                        <div style="text-align: center;">
                                                            <input type="file" class="signature-upload-input signature-file-input" data-policy="leave_policy" accept="image/*" style="display: none;">
                                                            <button type="button" class="upload-btn" onclick="$('.signature-file-input[data-policy=\'leave_policy\']').click();" style="display: block;">
                                                                Upload Signature
                                                            </button>
                                                            <img class="signature-preview-img" data-policy="leave_policy" src="" style="display: none; max-width: 150px; max-height: 80px; border: 1px solid #ddd; padding: 5px;">
                                                        </div>
                                                    </div>
                                                    <div class="signature-line"></div>
                                                    <div class="signature-name" id="employee_name_leave_policy">Employee Name</div>
                                                    <div class="signature-date" id="signature_date_leave_policy">Date: ___________</div>
                                                </div>
                                                
                                                <div class="signature-box">
                                                    <p>Company Representative</p>
                                                    @if(!empty($companySignDataUri))
                                                        <img src="{{ $companySignDataUri }}" alt="Authorized Signatory" class="company-signatory-image">
                                                    @else
                                                        <div style="height: 80px;"></div>
                                                    @endif
                                                    <div class="signature-line"></div>
                                                    <div class="signature-name">Authorized Signatory</div>
                                                    <div class="signature-date">Date: ___________</div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="policy-page-number">Page {{ $totalPages + 1 }} (Final)</div>
                                        
                                        <!-- Footer -->
                                        <div class="policy-page-footer-section">
                                            <p><span class="policy-page-footer-icon">📍</span> Address: 3rd Floor B5-B6 Platinum Plaza, Near Mata Mandir, Bhopal</p>
                                            <p>This is an official document. Generated on {{ now()->format('d-m-Y H:i:s') }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- POSH Policy Tab -->
                            <div class="tab-pane" id="posh_policy_tab">
                                <div class="policy-pages-container">
                                    @php
                                        $pages = \Modules\Essentials\Entities\PolicyTemplates::getTemplatePages('posh_policy');
                                        $totalPages = count($pages);
                                    @endphp
                                    
                                    @foreach($pages as $pageIndex => $pageContent)
                                        <div class="policy-page">
                                            <!-- Header on every page -->
                                            <div class="policy-page-header-section">
                                                <div class="policy-page-logo">
                                                    @php
                                                        $svgPath = public_path('images/logo-akalp.svg');
                                                        $svgBase64 = null;
                                                        if(file_exists($svgPath)) {
                                                            $svgContent = file_get_contents($svgPath);
                                                            $svgBase64 = 'data:image/svg+xml;base64,' . base64_encode($svgContent);
                                                        }
                                                    @endphp
                                                    @if($svgBase64)
                                                        <img src="{{ $svgBase64 }}" alt="AKALP Logo">
                                                    @else
                                                        <span class="policy-page-logo-text">AKALP</span>
                                                    @endif
                                                </div>
                                                <div class="policy-page-contact">
                                                    <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48Y2lyY2xlIGN4PSIxMiIgY3k9IjEyIiByPSIxMCIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjIiLz48cGF0aCBkPSJNMTIgNlYxMkwxNiAxNCIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjEuNSIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIi8+PC9zdmc+" alt="web"> www.akalptechnomediasolutions.com</p>
                                                    <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB4PSIyIiB5PSI0IiB3aWR0aD0iMjAiIGhlaWdodD0iMTYiIHJ4PSIyIiBzdHJva2U9IiM4QjE1MzgiIHN0cm9rZS13aWR0aD0iMiIvPjxwYXRoIGQ9Ik0yIDZMMTIgMTNMMjIgNiIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjIiIHN0cm9rZS1saW5lY2FwPSJyb3VuZCIgc3Ryb2tlLWxpbmVqb2luPSJyb3VuZCIvPjwvc3ZnPg==" alt="email"> akalptechnomediasolutions@gmail.com</p>
                                                    <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cGF0aCBkPSJNMyA5QzMgNS4xMzQwMSA2LjEzNDAxIDIgMTAgMkMxMy44NjYgMiAxNyA1LjEzNDAxIDE3IDlDMTcgMTQgMTAgMjIgMTAgMjJTMyAxNCAzIDlaIiBzdHJva2U9IiM4QjE1MzgiIHN0cm9rZS13aWR0aD0iMiIvPjxjaXJjbGUgY3g9IjEwIiBjeT0iOSIgcj0iMiIgZmlsbD0iIzhCMTUzOCIvPjwvc3ZnPg==" alt="phone"> +91 8085504485, +91 9826068413</p>
                                                </div>
                                            </div>
                                            
                                            <div class="policy-content-section">
                                                {!! $pageContent !!}
                                            </div>
                                            
                                            <!-- Acknowledgement on every page -->
                                            <div class="acknowledgement-box">
                                                <label>
                                                    <input type="checkbox" class="policy-acknowledgement" data-policy="posh_policy">
                                                    I acknowledge that I have read this section of the POSH Policy
                                                </label>
                                            </div>
                                            
                                            <div class="policy-page-number">Page {{ $pageIndex + 1 }} of {{ $totalPages }}</div>
                                            
                                            <!-- Footer -->
                                            <div class="policy-page-footer-section">
                                                <p><span class="policy-page-footer-icon">📍</span> Address: 3rd Floor B5-B6 Platinum Plaza, Near Mata Mandir, Bhopal</p>
                                                <p>This is an official document. Generated on {{ now()->format('d-m-Y H:i:s') }}</p>
                                            </div>
                                        </div>
                                    @endforeach
                                    
                                    <!-- Last Page - Signature -->
                                    <div class="policy-page">
                                        <!-- Header on final page -->
                                        <div class="policy-page-header-section">
                                            <div class="policy-page-logo">
                                                @php
                                                    $svgPath = public_path('images/logo-akalp.svg');
                                                    $svgBase64 = null;
                                                    if(file_exists($svgPath)) {
                                                        $svgContent = file_get_contents($svgPath);
                                                        $svgBase64 = 'data:image/svg+xml;base64,' . base64_encode($svgContent);
                                                    }
                                                @endphp
                                                @if($svgBase64)
                                                    <img src="{{ $svgBase64 }}" alt="AKALP Logo">
                                                @else
                                                    <span class="policy-page-logo-text">AKALP</span>
                                                @endif
                                            </div>
                                            <div class="policy-page-contact">
                                                <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48Y2lyY2xlIGN4PSIxMiIgY3k9IjEyIiByPSIxMCIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjIiLz48cGF0aCBkPSJNMTIgNlYxMkwxNiAxNCIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjEuNSIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIi8+PC9zdmc+" alt="web"> www.akalptechnomediasolutions.com</p>
                                                <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB4PSIyIiB5PSI0IiB3aWR0aD0iMjAiIGhlaWdodD0iMTYiIHJ4PSIyIiBzdHJva2U9IiM4QjE1MzgiIHN0cm9rZS13aWR0aD0iMiIvPjxwYXRoIGQ9Ik0yIDZMMTIgMTNMMjIgNiIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjIiIHN0cm9rZS1saW5lY2FwPSJyb3VuZCIgc3Ryb2tlLWxpbmVqb2luPSJyb3VuZCIvPjwvc3ZnPg==" alt="email"> akalptechnomediasolutions@gmail.com</p>
                                                <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cGF0aCBkPSJNMyA5QzMgNS4xMzQwMSA2LjEzNDAxIDIgMTAgMkMxMy44NjYgMiAxNyA1LjEzNDAxIDE3IDlDMTcgMTQgMTAgMjIgMTAgMjJTMyAxNCAzIDlaIiBzdHJva2U9IiM4QjE1MzgiIHN0cm9rZS13aWR0aD0iMiIvPjxjaXJjbGUgY3g9IjEwIiBjeT0iOSIgcj0iMiIgZmlsbD0iIzhCMTUzOCIvPjwvc3ZnPg==" alt="phone"> +91 8085504485, +91 9826068413</p>
                                            </div>
                                        </div>
                                        
                                        <div class="policy-page-header">
                                            <h2>Employee Acknowledgment & Signature</h2>
                                        </div>
                                        
                                        <div class="acknowledgement-box" style="margin-top: 40px;">
                                            <p style="margin: 0 0 15px 0; font-weight: 600; color: #8B1538;">
                                                By signing below, I confirm that:
                                            </p>
                                            <ul style="margin: 0; padding-left: 20px;">
                                                <li>I have read and understood all sections of the POSH Policy</li>
                                                <li>I agree to comply with all terms and conditions</li>
                                                <li>I understand the consequences of non-compliance</li>
                                            </ul>
                                        </div>
                                        
                                        <div class="signature-section-final">
                                            <h3>Signatures</h3>
                                            <div class="signature-boxes">
                                                <div class="signature-box">
                                                    <p>Employee Signature</p>
                                                    <div class="signature-upload-area" id="signature_upload_posh_policy">
                                                        <div style="text-align: center;">
                                                            <input type="file" class="signature-upload-input signature-file-input" data-policy="posh_policy" accept="image/*" style="display: none;">
                                                            <button type="button" class="upload-btn" onclick="$('.signature-file-input[data-policy=\'posh_policy\']').click();" style="display: block;">
                                                                Upload Signature
                                                            </button>
                                                            <img class="signature-preview-img" data-policy="posh_policy" src="" style="display: none; max-width: 150px; max-height: 80px; border: 1px solid #ddd; padding: 5px;">
                                                        </div>
                                                    </div>
                                                    <div class="signature-line"></div>
                                                    <div class="signature-name" id="employee_name_posh_policy">Employee Name</div>
                                                    <div class="signature-date" id="signature_date_posh_policy">Date: ___________</div>
                                                </div>
                                                
                                                <div class="signature-box">
                                                    <p>Company Representative</p>
                                                    @if(!empty($companySignDataUri))
                                                        <img src="{{ $companySignDataUri }}" alt="Authorized Signatory" class="company-signatory-image">
                                                    @else
                                                        <div style="height: 80px;"></div>
                                                    @endif
                                                    <div class="signature-line"></div>
                                                    <div class="signature-name">Authorized Signatory</div>
                                                    <div class="signature-date">Date: ___________</div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="policy-page-number">Page {{ $totalPages + 1 }} (Final)</div>
                                        
                                        <!-- Footer -->
                                        <div class="policy-page-footer-section">
                                            <p><span class="policy-page-footer-icon">📍</span> Address: 3rd Floor B5-B6 Platinum Plaza, Near Mata Mandir, Bhopal</p>
                                            <p>This is an official document. Generated on {{ now()->format('d-m-Y H:i:s') }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            @include('essentials::policy.partials.internship_policy_tab')

                            <!-- NDA Policy Tab -->
                            <div class="tab-pane" id="nda_policy_tab">
                                <div class="policy-pages-container">
                                    @php
                                        $pages = \Modules\Essentials\Entities\PolicyTemplates::getTemplatePages('nda_policy');
                                        $totalPages = count($pages);
                                    @endphp
                                    
                                    @foreach($pages as $pageIndex => $pageContent)
                                        <div class="policy-page">
                                            <!-- Header on every page -->
                                            <div class="policy-page-header-section">
                                                <div class="policy-page-logo">
                                                    @php
                                                        $svgPath = public_path('images/logo-akalp.svg');
                                                        $svgBase64 = null;
                                                        if(file_exists($svgPath)) {
                                                            $svgContent = file_get_contents($svgPath);
                                                            $svgBase64 = 'data:image/svg+xml;base64,' . base64_encode($svgContent);
                                                        }
                                                    @endphp
                                                    @if($svgBase64)
                                                        <img src="{{ $svgBase64 }}" alt="AKALP Logo">
                                                    @else
                                                        <span class="policy-page-logo-text">AKALP</span>
                                                    @endif
                                                </div>
                                                <div class="policy-page-contact">
                                                    <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48Y2lyY2xlIGN4PSIxMiIgY3k9IjEyIiByPSIxMCIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjIiLz48cGF0aCBkPSJNMTIgNlYxMkwxNiAxNCIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjEuNSIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIi8+PC9zdmc+" alt="web"> www.akalptechnomediasolutions.com</p>
                                                    <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB4PSIyIiB5PSI0IiB3aWR0aD0iMjAiIGhlaWdodD0iMTYiIHJ4PSIyIiBzdHJva2U9IiM4QjE1MzgiIHN0cm9rZS13aWR0aD0iMiIvPjxwYXRoIGQ9Ik0yIDZMMTIgMTNMMjIgNiIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjIiIHN0cm9rZS1saW5lY2FwPSJyb3VuZCIgc3Ryb2tlLWxpbmVqb2luPSJyb3VuZCIvPjwvc3ZnPg==" alt="email"> akalptechnomediasolutions@gmail.com</p>
                                                    <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cGF0aCBkPSJNMyA5QzMgNS4xMzQwMSA2LjEzNDAxIDIgMTAgMkMxMy44NjYgMiAxNyA1LjEzNDAxIDE3IDlDMTcgMTQgMTAgMjIgMTAgMjJTMyAxNCAzIDlaIiBzdHJva2U9IiM4QjE1MzgiIHN0cm9rZS13aWR0aD0iMiIvPjxjaXJjbGUgY3g9IjEwIiBjeT0iOSIgcj0iMiIgZmlsbD0iIzhCMTUzOCIvPjwvc3ZnPg==" alt="phone"> +91 8085504485, +91 9826068413</p>
                                                </div>
                                            </div>
                                            
                                            <div class="policy-content-section">
                                                {!! $pageContent !!}
                                            </div>
                                            
                                            <!-- Acknowledgement on every page -->
                                            <div class="acknowledgement-box">
                                                <label>
                                                    <input type="checkbox" class="policy-acknowledgement" data-policy="nda_policy">
                                                    I acknowledge that I have read this section of the NDA Policy
                                                </label>
                                            </div>
                                            
                                            <div class="policy-page-number">Page {{ $pageIndex + 1 }} of {{ $totalPages }}</div>
                                            
                                            <!-- Footer -->
                                            <div class="policy-page-footer-section">
                                                <p><span class="policy-page-footer-icon">📍</span> Address: 3rd Floor B5-B6 Platinum Plaza, Near Mata Mandir, Bhopal</p>
                                                <p>This is an official document. Generated on {{ now()->format('d-m-Y H:i:s') }}</p>
                                            </div>
                                        </div>
                                    @endforeach
                                    
                                    <!-- Last Page - Signature -->
                                    <div class="policy-page">
                                        <!-- Header on final page -->
                                        <div class="policy-page-header-section">
                                            <div class="policy-page-logo">
                                                @php
                                                    $svgPath = public_path('images/logo-akalp.svg');
                                                    $svgBase64 = null;
                                                    if(file_exists($svgPath)) {
                                                        $svgContent = file_get_contents($svgPath);
                                                        $svgBase64 = 'data:image/svg+xml;base64,' . base64_encode($svgContent);
                                                    }
                                                @endphp
                                                @if($svgBase64)
                                                    <img src="{{ $svgBase64 }}" alt="AKALP Logo">
                                                @else
                                                    <span class="policy-page-logo-text">AKALP</span>
                                                @endif
                                            </div>
                                            <div class="policy-page-contact">
                                                <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48Y2lyY2xlIGN4PSIxMiIgY3k9IjEyIiByPSIxMCIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjIiLz48cGF0aCBkPSJNMTIgNlYxMkwxNiAxNCIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjEuNSIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIi8+PC9zdmc+" alt="web"> www.akalptechnomediasolutions.com</p>
                                                <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB4PSIyIiB5PSI0IiB3aWR0aD0iMjAiIGhlaWdodD0iMTYiIHJ4PSIyIiBzdHJva2U9IiM4QjE1MzgiIHN0cm9rZS13aWR0aD0iMiIvPjxwYXRoIGQ9Ik0yIDZMMTIgMTNMMjIgNiIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjIiIHN0cm9rZS1saW5lY2FwPSJyb3VuZCIgc3Ryb2tlLWxpbmVqb2luPSJyb3VuZCIvPjwvc3ZnPg==" alt="email"> akalptechnomediasolutions@gmail.com</p>
                                                <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cGF0aCBkPSJNMyA5QzMgNS4xMzQwMSA2LjEzNDAxIDIgMTAgMkMxMy44NjYgMiAxNyA1LjEzNDAxIDE3IDlDMTcgMTQgMTAgMjIgMTAgMjJTMyAxNCAzIDlaIiBzdHJva2U9IiM4QjE1MzgiIHN0cm9rZS13aWR0aD0iMiIvPjxjaXJjbGUgY3g9IjEwIiBjeT0iOSIgcj0iMiIgZmlsbD0iIzhCMTUzOCIvPjwvc3ZnPg==" alt="phone"> +91 8085504485, +91 9826068413</p>
                                            </div>
                                        </div>
                                        
                                        <div class="policy-page-header">
                                            <h2>Employee Acknowledgment & Signature</h2>
                                        </div>
                                        
                                        <div class="acknowledgement-box" style="margin-top: 40px;">
                                            <p style="margin: 0 0 15px 0; font-weight: 600; color: #8B1538;">
                                                By signing below, I confirm that:
                                            </p>
                                            <ul style="margin: 0; padding-left: 20px;">
                                                <li>I have read and understood all sections of the NDA Policy</li>
                                                <li>I agree to comply with all terms and conditions</li>
                                                <li>I understand the consequences of non-compliance</li>
                                            </ul>
                                        </div>
                                        
                                        <div class="signature-section-final">
                                            <h3>Signatures</h3>
                                            <div class="signature-boxes">
                                                <div class="signature-box">
                                                    <p>Employee Signature</p>
                                                    <div class="signature-upload-area" id="signature_upload_nda_policy">
                                                        <div style="text-align: center;">
                                                            <input type="file" class="signature-upload-input signature-file-input" data-policy="nda_policy" accept="image/*" style="display: none;">
                                                            <button type="button" class="upload-btn" onclick="$('.signature-file-input[data-policy=\'nda_policy\']').click();" style="display: block;">
                                                                Upload Signature
                                                            </button>
                                                            <img class="signature-preview-img" data-policy="nda_policy" src="" style="display: none; max-width: 150px; max-height: 80px; border: 1px solid #ddd; padding: 5px;">
                                                        </div>
                                                    </div>
                                                    <div class="signature-line"></div>
                                                    <div class="signature-name" id="employee_name_nda_policy">Employee Name</div>
                                                    <div class="signature-date" id="signature_date_nda_policy">Date: ___________</div>
                                                </div>
                                                
                                                <div class="signature-box">
                                                    <p>Company Representative</p>
                                                    @if(!empty($companySignDataUri))
                                                        <img src="{{ $companySignDataUri }}" alt="Authorized Signatory" class="company-signatory-image">
                                                    @else
                                                        <div style="height: 80px;"></div>
                                                    @endif
                                                    <div class="signature-line"></div>
                                                    <div class="signature-name">Authorized Signatory</div>
                                                    <div class="signature-date">Date: ___________</div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="policy-page-number">Page {{ $totalPages + 1 }} (Final)</div>
                                        
                                        <!-- Footer -->
                                        <div class="policy-page-footer-section">
                                            <p><span class="policy-page-footer-icon">📍</span> Address: 3rd Floor B5-B6 Platinum Plaza, Near Mata Mandir, Bhopal</p>
                                            <p>This is an official document. Generated on {{ now()->format('d-m-Y H:i:s') }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

@stop

@section('css')
<style>
    .letterhead-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 15px 20px;
        background: white;
        border-bottom: 3px solid #8B1538;
        margin-bottom: 20px;
    }
    .letterhead-left {
        flex: 0 0 auto;
        padding-right: 30px;
    }
    .letterhead-logo {
        max-width: 180px;
        height: auto;
        display: block;
    }
    .letterhead-right {
        flex: 1;
        text-align: right;
        font-size: 13px;
        color: #555;
    }
    .letterhead-right p {
        margin: 3px 0;
        line-height: 1.4;
    }
    .letterhead-right p strong {
        font-weight: 600;
    }
    .letterhead-footer {
        background: #8B1538;
        color: white;
        text-align: center;
        padding: 15px;
        margin-top: 30px;
        font-size: 12px;
    }
    .letterhead-footer p {
        margin: 0;
    }
    .policy-header {
        border-bottom: 2px solid #8B1538;
        padding-bottom: 15px;
        margin-bottom: 20px;
    }
    .policy-header h2 {
        color: #8B1538;
        margin: 0;
        display: inline-block;
    }
    .policy-content {
        padding: 20px;
        background: #fff;
        line-height: 1.8;
    }
    .policy-content h2 {
        color: #8B1538;
        border-bottom: 2px solid #8B1538;
        padding-bottom: 10px;
        margin-top: 30px;
    }
    .policy-content h3 {
        color: #2c3e50;
        margin-top: 25px;
        font-size: 18px;
    }
    .policy-content h4 {
        color: #34495e;
        margin-top: 20px;
        font-size: 16px;
    }
    .policy-content ul {
        margin-left: 20px;
        margin-bottom: 15px;
    }
    .policy-content li {
        margin-bottom: 8px;
    }
    .policy-content p {
        margin-bottom: 15px;
        text-align: justify;
    }
    .signature-section {
        background: #f9f9f9;
        border-radius: 5px;
    }
    .nav-tabs-custom > .nav-tabs > li.active {
        border-top-color: #8B1538;
    }
    .nav-tabs-custom > .nav-tabs > li.active > a {
        border-top-color: #8B1538;
    }
    .box-success {
        border-top-color: #00a65a;
    }
    .signature-display {
        margin-top: 30px;
        padding: 15px;
        border-top: 2px solid #8B1538;
        text-align: right;
    }
    .signature-display img {
        max-width: 150px !important;
        max-height: 80px !important;
        border: 1px solid #ddd;
        padding: 5px;
        display: block;
        margin-left: auto;
        margin-right: 0;
        margin-bottom: 10px;
    }
    .signature-display p {
        margin: 5px 0;
        text-align: right;
    }
</style>
@endsection

@section('javascript')
<script type="text/javascript">
    var selectedUser = null;
    var selectedPolicy = null;
    var signatureFile = null;
    var policyTypes = ['company_policy', 'leave_policy', 'posh_policy', 'internship_policy', 'nda_policy'];
    function getSignatureSrc(response) {
        return response.signature_data_uri || response.signature || '';
    }

    function isAcknowledgementComplete(policyType) {
        var checkboxes = $('input.policy-acknowledgement[data-policy="' + policyType + '"]');
        return checkboxes.length > 0 && checkboxes.filter(':checked').length === checkboxes.length;
    }

    function updateAcknowledgementGate(policyType) {
        var uploadArea = $('#signature_upload_' + policyType);
        var uploadBtn = uploadArea.find('.upload-btn');
        var fileInput = uploadArea.find('.signature-file-input');
        var completed = isAcknowledgementComplete(policyType);

        if (completed) {
            uploadArea.show();
            uploadBtn.show();
            fileInput.prop('disabled', false);
        } else {
            // User must check all acknowledgement boxes first.
            uploadArea.show();
            uploadBtn.hide();
            fileInput.val('');
            fileInput.prop('disabled', true);
        }
    }

    $(document).ready(function() {
        $('.select2').select2();

        // Auto-load signatures on page load for "All Company Policies" section
        // Wait for select2 to initialize, then trigger change event
        setTimeout(function() {
            var selectedUserId = $('#user_filter_policies').val();
            if (selectedUserId) {
                $('#user_filter_policies').trigger('change');
            }
        }, 500);

        // Acknowledgement checkbox - require ALL pages acknowledged before upload
        $(document).on('change', '.policy-acknowledgement', function() {
            var policy = $(this).data('policy');
            updateAcknowledgementGate(policy);
        });

        // NOTE:
        // A legacy duplicate handler existed here and referenced a non-existent
        // ".signature-upload-section" container, which could throw JS errors on file select.
        // The active upload flow is handled in the later ".signature-file-input" handler.

        // Download PDF button
        $(document).on('click', '.download-policy-pdf-btn', function() {
            var policy = $(this).data('policy');
            var userId = $('#user_filter_policies').val();
            
            if (!userId) {
                alert('Please select a user');
                return;
            }
            
            var url = '{{ route("policy.downloadUserPolicyPdf") }}?user_id=' + userId + '&policy_type=' + policy;
            window.location.href = url;
        });

        // View Policy Button
        $('#view_policy_btn').click(function() {
            var userId = $('#user_filter').val();
            var policyType = $('#policy_filter').val();

            if (!userId) {
                alert('Please select a user');
                return;
            }

            if (!policyType) {
                alert('Please select a policy');
                return;
            }

            selectedUser = userId;
            selectedPolicy = policyType;

            // Get user name
            var userName = $('#user_filter option:selected').text();
            $('#employee_name').val(userName);

            // Load policy content
            $.ajax({
                url: '{{ route("policy.getPolicyContent") }}',
                type: 'GET',
                data: { 
                    user_id: userId,
                    policy_type: policyType 
                },
                success: function(response) {
                    if (response.success) {
                        var policyTitles = {
                            'company_policy': 'Company Policy',
                            'leave_policy': 'Leave Policy',
                            'posh_policy': 'POSH Policy',
                            'internship_policy': 'Internship Policy',
                            'nda_policy': 'NDA Policy'
                        };
                        
                        $('#policy_title').text(policyTitles[policyType]);
                        $('#policy_content_area').html(response.content);
                        $('#policy_display').slideDown();

                        // Check if user has signature
                        $.ajax({
                            url: '{{ route("policy.getUserSignature") }}',
                            type: 'GET',
                            data: { 
                                user_id: userId,
                                policy_type: policyType 
                            },
                            success: function(sigResponse) {
                                if (sigResponse.success && sigResponse.signature) {
                                    // Signature exists - show it and disable upload
                                    $('#signature_img').attr('src', sigResponse.signature);
                                    $('#signature_preview').show();
                                    $('#signature_upload').prop('disabled', true).hide();
                                    $('#photo_upload').prop('disabled', true).hide();
                                    $('#save_signature_btn').prop('disabled', true).html('<i class="fa fa-check"></i> Already Acknowledged');
                                    $('#save_signature_btn').css('background-color', '#28a745').css('border-color', '#28a745').css('cursor', 'not-allowed');
                                    
                                    // Show message
                                    if ($('#already_signed_message').length === 0) {
                                        $('#policy_display .signature-section').prepend(
                                            '<div id="already_signed_message" class="alert alert-success" style="margin-bottom: 20px;">' +
                                            '<i class="fa fa-check-circle"></i> This policy has been signed and acknowledged on ' + sigResponse.signed_date +
                                            '</div>'
                                        );
                                    }
                                } else {
                                    // No signature - enable upload
                                    $('#signature_preview').hide();
                                    $('#signature_upload').prop('disabled', false).show();
                                    $('#photo_upload').prop('disabled', false).show();
                                    $('#save_signature_btn').prop('disabled', false).html('<i class="fa fa-save"></i> Save Signature & Photo');
                                    $('#save_signature_btn').css('background-color', '').css('border-color', '').css('cursor', 'pointer');
                                    $('#already_signed_message').remove();
                                }
                            },
                            error: function() {
                                // On error, enable upload
                                $('#signature_preview').hide();
                                $('#signature_upload').prop('disabled', false).show();
                                $('#photo_upload').prop('disabled', false).show();
                                $('#save_signature_btn').prop('disabled', false).html('<i class="fa fa-save"></i> Save Signature & Photo');
                                $('#save_signature_btn').css('background-color', '').css('border-color', '').css('cursor', 'pointer');
                                $('#already_signed_message').remove();
                            }
                        });
                    }
                },
                error: function() {
                    alert('Error loading policy');
                }
            });
        });

        // Signature Upload Preview
        $('#signature_upload').change(function(e) {
            var file = e.target.files[0];
            if (file) {
                signatureFile = file;
                var reader = new FileReader();
                reader.onload = function(e) {
                    $('#signature_img').attr('src', e.target.result);
                    $('#signature_preview').show();
                }
                reader.readAsDataURL(file);
            }
        });

        // Photo Upload Preview
        var photoFile = null;
        $('#photo_upload').change(function(e) {
            var file = e.target.files[0];
            if (file) {
                photoFile = file;
                var reader = new FileReader();
                reader.onload = function(e) {
                    $('#photo_img').attr('src', e.target.result);
                    $('#photo_preview').show();
                }
                reader.readAsDataURL(file);
            }
        });

        // Save Signature and Photo
        $('#save_signature_btn').click(function() {
            // Check if button is disabled
            if ($(this).prop('disabled')) {
                alert('Signature already acknowledged for this policy');
                return;
            }

            if (!selectedUser || !selectedPolicy) {
                alert('Please select user and policy first');
                return;
            }

            if (!signatureFile && !$('#signature_img').attr('src')) {
                alert('Please upload signature');
                return;
            }

            var formData = new FormData();
            formData.append('user_id', selectedUser);
            formData.append('policy_type', selectedPolicy);
            if (signatureFile) {
                formData.append('signature', signatureFile);
            }
            if (photoFile) {
                formData.append('photo', photoFile);
            }
            formData.append('_token', '{{ csrf_token() }}');

            $.ajax({
                url: '{{ route("policy.saveSignature") }}',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        alert('Signature saved successfully!');
                        // Reset form
                        $('#signature_upload').val('');
                        signatureFile = null;
                        // Refresh signatures in policy tabs if same user selected
                        if ($('#user_filter_policies').val() == selectedUser) {
                            $('#user_filter_policies').trigger('change');
                        }
                        // Reload policy to show updated status
                        $('#view_policy_btn').click();
                    }
                },
                error: function(xhr) {
                    console.log(xhr);
                    alert('Error saving signature: ' + (xhr.responseJSON?.message || 'Unknown error'));
                }
            });
        });

        // Download PDF
        $('#download_pdf_btn').click(function() {
            var userId = $('#user_filter').val();
            var policyType = $('#policy_filter').val();

            if (!userId) {
                alert('Please select a user');
                return;
            }

            if (!policyType) {
                alert('Please select a policy');
                return;
            }

            // Check if user has signed the policy before allowing download
            $.ajax({
                url: '{{ route("policy.getUserSignature") }}',
                type: 'GET',
                data: { 
                    user_id: userId,
                    policy_type: policyType 
                },
                success: function(response) {
                    if (response.success && response.signature) {
                        // User has signed, allow download
                        var url = '{{ route("policy.downloadUserPolicyPdf") }}?user_id=' + userId + '&policy_type=' + policyType;
                        window.location.href = url;
                    } else if (!isAcknowledgementComplete(policyType)) {
                        alert('Please acknowledge all pages of this policy and upload signature before downloading PDF.');
                    } else {
                        // User has not signed
                        alert('Cannot download PDF. The selected user must sign and acknowledge the policy first.');
                    }
                },
                error: function() {
                    alert('Error checking signature status. Please try again.');
                }
            });
        });

        function validateSignatureFile(file) {
            if (!file) return false;
            var allowedTypes = ['image/jpeg', 'image/png'];
            var ext = (file.name.split('.').pop() || '').toLowerCase();
            if (allowedTypes.indexOf(file.type) === -1 || ['jpg', 'jpeg', 'png'].indexOf(ext) === -1) {
                var msg = 'Only JPG, JPEG, or PNG signature images are allowed.';
                if (typeof toastr !== 'undefined') toastr.error(msg); else alert(msg);
                return false;
            }
            if (file.size > 2 * 1024 * 1024) {
                var sizeMsg = 'Signature image size must not exceed 2 MB.';
                if (typeof toastr !== 'undefined') toastr.error(sizeMsg); else alert(sizeMsg);
                return false;
            }
            return true;
        }

        // Handle signature file upload in All Policies section
        $(document).on('change', '.signature-file-input', function() {
            var $fileInput = $(this);
            var policyType = $fileInput.data('policy');
            var file = this.files[0];
            
            if (!file) {
                return;
            }

            if (!validateSignatureFile(file)) {
                $fileInput.val('');
                return;
            }

            if (!isAcknowledgementComplete(policyType)) {
                alert('Please check acknowledgement on all policy pages first.');
                $fileInput.val('');
                return;
            }
            
            // Check if user is selected
            var userId = $('#user_filter_policies').val();
            if (!userId) {
                alert('Please select a user first');
                $fileInput.val(''); // Clear the file input
                return;
            }
            
            // Show preview
            var reader = new FileReader();
            reader.onload = function(e) {
                $('.signature-preview-img[data-policy="' + policyType + '"]').attr('src', e.target.result).show();
            }
            reader.readAsDataURL(file);
            
            // Auto-save signature
            var formData = new FormData();
            formData.append('user_id', userId);
            formData.append('policy_type', policyType);
            formData.append('signature', file);
            formData.append('_token', '{{ csrf_token() }}');
            
            $.ajax({
                url: '{{ route("policy.saveSignature") }}',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    var uploadArea = $('#signature_upload_' + policyType);
                    if (response && response.success) {
                        // Hide upload button & input, keep preview image visible
                        uploadArea.find('.signature-file-input, .upload-btn').hide();
                        uploadArea.find('.signature-file-input').prop('disabled', true);
                        uploadArea.find('.signature-preview-img').show();
                        if (response.signature) {
                            uploadArea.find('.signature-preview-img').attr('src', getSignatureSrc(response));
                        }
                        
                        // Update employee name and date
                        $('#employee_name_' + policyType).text(response.user_name || 'Employee Name');
                        $('#signature_date_' + policyType).text('Date: ' + response.signed_date);
                        
                        // Lock acknowledgement checkboxes
                        var checkboxes = $('input.policy-acknowledgement[data-policy="' + policyType + '"]');
                        if (checkboxes.length) {
                            checkboxes.prop('checked', true).prop('disabled', true);
                            checkboxes.closest('.acknowledgement-box').css({
                                'background-color': '#d4edda',
                                'border-left-color': '#28a745'
                            });
                        }
                        if (typeof toastr !== 'undefined') {
                            toastr.success(response.message || 'Signature saved successfully!');
                        }
                    } else {
                        uploadArea.find('.signature-preview-img').hide().attr('src', '');
                        var errMsg = (response && response.message) ? response.message : 'Failed to save signature.';
                        if (typeof toastr !== 'undefined') toastr.error(errMsg); else alert(errMsg);
                    }
                    $fileInput.val('');
                },
                error: function(xhr) {
                    $('#signature_upload_' + policyType).find('.signature-preview-img').hide().attr('src', '');
                    var errMsg = 'Error saving signature: ' + (xhr.responseJSON?.message || 'Unknown error');
                    if (typeof toastr !== 'undefined') toastr.error(errMsg); else alert(errMsg);
                    $fileInput.val(''); // Clear the file input on error
                }
            });
        });

        // Load signatures when user is selected in All Policies section
        $('#user_filter_policies').change(function() {
            var userId = $(this).val();
            
            if (!userId) {
                $('.signature-preview-img').hide();
                $('.signature-upload-area').show();
                $('input.policy-acknowledgement').prop('checked', false).prop('disabled', false);
                policyTypes.forEach(function(policyType) {
                    updateAcknowledgementGate(policyType);
                });
                return;
            }
            
            policyTypes.forEach(function(policyType) {
                $.ajax({
                    url: '{{ route("policy.getUserSignature") }}',
                    type: 'GET',
                    data: { 
                        user_id: userId,
                        policy_type: policyType 
                    },
                    success: function(response) {
                        var uploadArea = $('#signature_upload_' + policyType);
                        var uploadBtn = uploadArea.find('.upload-btn');
                        var fileInput = uploadArea.find('.signature-file-input');
                        var previewImg = uploadArea.find('.signature-preview-img');
                        var employeeNameDiv = $('#employee_name_' + policyType);
                        var signatureDateDiv = $('#signature_date_' + policyType);
                        
                        if (response.success && response.signature) {
                            // Signature exists - show it and hide upload
                            previewImg.attr('src', getSignatureSrc(response)).show();
                            uploadBtn.hide();
                            fileInput.hide();
                            fileInput.prop('disabled', true);
                            employeeNameDiv.text(response.user_name || 'Employee Name');
                            signatureDateDiv.text('Date: ' + response.signed_date);
                            
                            // Auto-check and disable acknowledgement checkbox
                            var checkboxes = $('input.policy-acknowledgement[data-policy="' + policyType + '"]');
                            if (checkboxes.length) {
                                checkboxes.prop('checked', true).prop('disabled', true);
                                // Add visual indicator that it's locked
                                checkboxes.closest('.acknowledgement-box').css({
                                    'background-color': '#d4edda',
                                    'border-left-color': '#28a745'
                                });
                            }
                        } else {
                            // No signature - show upload button
                            previewImg.hide();
                            uploadBtn.show();
                            fileInput.show();
                            fileInput.prop('disabled', false);
                            employeeNameDiv.text('Employee Name');
                            signatureDateDiv.text('Date: ___________');
                            
                            // Uncheck and enable acknowledgement checkbox
                            var checkboxes = $('input.policy-acknowledgement[data-policy="' + policyType + '"]');
                            if (checkboxes.length) {
                                checkboxes.prop('checked', false).prop('disabled', false);
                                // Reset visual style
                                checkboxes.closest('.acknowledgement-box').css({
                                    'background-color': '',
                                    'border-left-color': ''
                                });
                            }

                            updateAcknowledgementGate(policyType);
                        }
                    },
                    error: function() {
                        // On error, show upload button
                        var uploadArea = $('#signature_upload_' + policyType);
                        uploadArea.find('.upload-btn').show();
                        uploadArea.find('.signature-file-input').show();
                        uploadArea.find('.signature-preview-img').hide();
                        updateAcknowledgementGate(policyType);
                    }
                });
            });
        });

        // Initialize upload gating on first load
        policyTypes.forEach(function(policyType) {
            updateAcknowledgementGate(policyType);
        });

        // Auto-open specific policy tab / user if navigated from a policy notification link
        (function() {
            var params = new URLSearchParams(window.location.search);
            var targetPolicy = params.get('policy');
            var targetUser = params.get('user_id');
            if (targetUser && $('#user_filter_policies option[value="' + targetUser + '"]').length) {
                $('#user_filter_policies').val(targetUser).trigger('change');
            }
            if (targetPolicy) {
                var $tabLink = $('.nav-tabs a[data-policy="' + targetPolicy + '"]');
                if ($tabLink.length) {
                    $tabLink.tab('show');
                }
            }
        })();

        // ==================== EDIT POLICY MODAL & LIVE UPDATE ====================
        var policyLabels = {
            company_policy: 'Company Policy',
            leave_policy: 'Leave Policy',
            posh_policy: 'POSH Policy',
            internship_policy: 'Internship Policy',
            nda_policy: 'NDA Policy'
        };
        var isHtmlSourceMode = false;

        function loadPolicyForEditing(policyType) {
            $('#edit_policy_type_select').val(policyType);
            $('#edit_policy_modal_title').text('Edit ' + (policyLabels[policyType] || 'Policy'));
            $('#edit_policy_meta_info').text('Loading policy content...');
            $('#edit_policy_wysiwyg').html('<p style="color:#64748b;">Loading...</p>');
            $('#edit_policy_html_source').val('');

            $.get("{{ route('policy.getTemplate') }}", { policy_type: policyType }, function(res) {
                if (res && res.success) {
                    $('#edit_policy_wysiwyg').html(res.template || '');
                    $('#edit_policy_html_source').val(res.template || '');
                    if (res.meta && res.meta.is_custom && res.meta.updated_at) {
                        $('#edit_policy_meta_info').text('Last updated by ' + (res.meta.updated_by_name || 'Admin') + ' on ' + res.meta.updated_at + ' (v' + (res.meta.version || 2) + ')');
                    } else {
                        $('#edit_policy_meta_info').text('Using default company template (v1)');
                    }
                } else {
                    toastr.error((res && res.message) ? res.message : 'Unable to load policy template.');
                }
            }).fail(function() {
                toastr.error('Failed to load policy template.');
            });
        }

        $('#open_edit_policy_modal_btn').on('click', function() {
            var activePolicy = $('.nav-tabs li.active a[data-policy]').data('policy') || 'company_policy';
            isHtmlSourceMode = false;
            $('#edit_policy_html_source').hide();
            $('#edit_policy_wysiwyg').show();
            $('#toggle_policy_html_btn').html('<i class="fa fa-code"></i> HTML');
            $('#edit_policy_modal').modal('show');
            loadPolicyForEditing(activePolicy);
        });

        $('#edit_policy_type_select').on('change', function() {
            loadPolicyForEditing($(this).val());
        });

        $(document).on('click', '.policy-editor-cmd', function(e) {
            e.preventDefault();
            var cmd = $(this).data('cmd');
            var val = $(this).data('val') || null;
            $('#edit_policy_wysiwyg').focus();
            document.execCommand(cmd, false, val);
        });

        $('#toggle_policy_html_btn').on('click', function() {
            if (!isHtmlSourceMode) {
                $('#edit_policy_html_source').val($('#edit_policy_wysiwyg').html()).show();
                $('#edit_policy_wysiwyg').hide();
                $(this).html('<i class="fa fa-eye"></i> Visual');
                isHtmlSourceMode = true;
            } else {
                $('#edit_policy_wysiwyg').html($('#edit_policy_html_source').val()).show();
                $('#edit_policy_html_source').hide();
                $(this).html('<i class="fa fa-code"></i> HTML');
                isHtmlSourceMode = false;
            }
        });

        $('#save_edited_policy_btn').on('click', function() {
            var $btn = $(this);
            var policyType = $('#edit_policy_type_select').val();
            var contentHtml = isHtmlSourceMode
                ? $('#edit_policy_html_source').val()
                : $('#edit_policy_wysiwyg').html();

            if (!contentHtml || !contentHtml.trim()) {
                toastr.error('Policy content cannot be empty.');
                return;
            }

            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Saving & Notifying...');

            $.ajax({
                url: "{{ route('policy.updateTemplate') }}",
                method: 'POST',
                dataType: 'json',
                data: {
                    _token: "{{ csrf_token() }}",
                    policy_type: policyType,
                    content: contentHtml,
                    require_resign: $('#edit_policy_require_resign').is(':checked') ? 1 : 0,
                    notify_all: $('#edit_policy_notify_all').is(':checked') ? 1 : 0
                },
                success: function(res) {
                    if (res && res.success) {
                        toastr.success(res.message || 'Policy updated successfully.');
                        $('#edit_policy_modal').modal('hide');
                        setTimeout(function() {
                            window.location.href = "{{ url('/hrm/policy') }}?policy=" + encodeURIComponent(policyType);
                        }, 600);
                    } else {
                        toastr.error((res && res.message) ? res.message : 'Failed to update policy.');
                    }
                },
                error: function(xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Error updating policy.';
                    toastr.error(msg);
                },
                complete: function() {
                    $btn.prop('disabled', false).html('<i class="fa fa-save"></i> Save Policy & Notify All');
                }
            });
        });
    });
</script>

@if(!empty($can_edit_policy))
<!-- Edit Company Policy Modal -->
<div class="modal fade" id="edit_policy_modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document" style="width:92%; max-width:980px;">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title"><i class="fa fa-edit"></i> <span id="edit_policy_modal_title">Edit Policy</span></h4>
            </div>
            <div class="modal-body">
                <div class="row" style="margin-bottom:12px;">
                    <div class="col-md-5">
                        <label>Policy Document</label>
                        <select id="edit_policy_type_select" class="form-control">
                            <option value="company_policy">Company Policy</option>
                            <option value="leave_policy">Leave Policy</option>
                            <option value="posh_policy">POSH Policy</option>
                            <option value="internship_policy">Internship Policy</option>
                            <option value="nda_policy">NDA Policy</option>
                        </select>
                    </div>
                    <div class="col-md-7" style="padding-top:26px;">
                        <small id="edit_policy_meta_info" class="text-muted"></small>
                    </div>
                </div>

                <!-- Formatting Toolbar -->
                <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-bottom:8px;">
                    <button type="button" class="btn btn-default btn-xs policy-editor-cmd" data-cmd="bold" title="Bold"><i class="fa fa-bold"></i></button>
                    <button type="button" class="btn btn-default btn-xs policy-editor-cmd" data-cmd="italic" title="Italic"><i class="fa fa-italic"></i></button>
                    <button type="button" class="btn btn-default btn-xs policy-editor-cmd" data-cmd="underline" title="Underline"><i class="fa fa-underline"></i></button>
                    <button type="button" class="btn btn-default btn-xs policy-editor-cmd" data-cmd="formatBlock" data-val="H3" title="Section Heading"><strong>H3</strong></button>
                    <button type="button" class="btn btn-default btn-xs policy-editor-cmd" data-cmd="formatBlock" data-val="P" title="Paragraph">P</button>
                    <button type="button" class="btn btn-default btn-xs policy-editor-cmd" data-cmd="insertUnorderedList" title="Bullet List"><i class="fa fa-list-ul"></i></button>
                    <button type="button" class="btn btn-default btn-xs policy-editor-cmd" data-cmd="insertOrderedList" title="Numbered List"><i class="fa fa-list-ol"></i></button>
                    <button type="button" class="btn btn-default btn-xs policy-editor-cmd" data-cmd="undo" title="Undo"><i class="fa fa-undo"></i></button>
                    <button type="button" id="toggle_policy_html_btn" class="btn btn-default btn-xs" style="margin-left:auto;"><i class="fa fa-code"></i> HTML</button>
                </div>

                <div id="edit_policy_wysiwyg" contenteditable="true"
                     style="background:#ffffff !important; color:#1e293b !important; border:1px solid #cbd5e1; border-radius:8px; padding:16px 20px; min-height:360px; max-height:460px; overflow-y:auto; line-height:1.6;">
                </div>
                <textarea id="edit_policy_html_source" class="form-control" rows="16"
                          style="display:none; font-family:monospace; font-size:12px;"></textarea>

                <div class="row" style="margin-top:14px;">
                    <div class="col-md-6">
                        <label style="font-weight:600; cursor:pointer;">
                            <input type="checkbox" id="edit_policy_notify_all" checked>
                            Send live notification to <strong>all active employees</strong>
                        </label>
                    </div>
                    <div class="col-md-6">
                        <label style="font-weight:600; cursor:pointer;">
                            <input type="checkbox" id="edit_policy_require_resign" checked>
                            Require employees to <strong>re-sign</strong> the updated policy
                        </label>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="button" id="save_edited_policy_btn" class="btn btn-primary">
                    <i class="fa fa-save"></i> Save Policy &amp; Notify All
                </button>
            </div>
        </div>
    </div>
</div>
@endif
@endsection
