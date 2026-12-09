<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>{{ $policy->title }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
        }
        @page { margin: 0; padding: 0; }
        body {
            font-family: Arial, sans-serif;
            color: #333;
            background: #fff;
        }
        .pdf-page {
            page-break-after: always;
            background: #fff;
            position: relative;
            min-height: 1122px;
        }
        .pdf-page.last-page {
            page-break-after: auto;
        }
        .letterhead {
            background: white;
            padding: 12px 28px;
            border-bottom: 3px solid #8B1538;
        }
        .letterhead-content { display: table; width: 100%; }
        .company-logo { display: table-cell; vertical-align: middle; width: 170px; }
        .logo-image {
            display: inline-block;
        }
        .logo-image img {
            max-width: 120px;
            height: auto;
            display: block;
        }
        .logo-text {
            font-size: 24px;
            font-weight: bold;
            color: #8B1538;
            display: block;
        }
        .contact-info { display: table-cell; vertical-align: middle; text-align: right; font-size: 10px; color: #555; }
        .contact-info p { margin: 3px 0; line-height: 1.5; }
        .contact-info img {
            width: 7px;
            height: 7px;
            margin-right: 10px;
            vertical-align: middle;
        }

        .content-wrapper { padding: 18px 28px 70px 28px; }
        .header { text-align: center; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid #8B1538; }
        .header h1 { margin: 0; color: #2f2f4f; font-size: 26px; text-transform: uppercase; letter-spacing: .4px; }
        .content { margin-top: 10px; font-size: 13px; line-height: 1.7; color: #333; text-align: justify; }
        .content h1 { font-size: 34px; color: #2f2f4f; text-align: center; margin: 6px 0 18px; }
        .content h2 { font-size: 22px; color: #8B1538; margin: 16px 0 10px; }
        .content h3 { font-size: 17px; color: #8B1538; margin: 16px 0 8px; }
        .content p { margin: 7px 0; }
        .content ul, .content ol { margin: 8px 0 10px 22px; }
        .content li { margin-bottom: 5px; }

        .ack-box {
            margin-top: 14px;
            padding: 10px 12px;
            background: #f5f5f5;
            border-left: 4px solid #8B1538;
            font-size: 11px;
        }
        .page-number {
            margin-top: 10px;
            font-size: 10px;
            color: #777;
            text-align: right;
        }
        .signature-section {
            margin-top: 50px;
            padding-top: 20px;
            border-top: 2px solid #8B1538;
            display: table;
            width: 100%;
            font-size: 11px;
            page-break-inside: avoid;
        }
        .signature-box {
            display: table-cell;
            width: 45%;
            text-align: center;
            vertical-align: top;
            padding: 8px;
        }
        .signature-image {
            max-width: 150px;
            max-height: 60px;
            margin-bottom: 6px;
            border: 1px solid #ddd;
            padding: 3px;
        }
        .signature-line {
            border-top: 1px solid #333;
            margin: 6px auto;
            width: 150px;
        }
        .footer {
            background: #8B1538;
            color: white;
            text-align: center;
            padding: 8px 10px;
            font-size: 9px;
            line-height: 1.2;
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
        }
    </style>
</head>
<body>
    @php
        $pdfLogoDataUri = null;
        $logoCandidates = [
            public_path('img/Akalp-Png-2-e1774258833177.webp'),
            'https://akalptechnomediasolutions.com/checkin/public/img/Akalp-Png-2-e1774258833177.webp',
            'C:\\Users\\Akalp\\Downloads\\Akalp-Png-2-e1774258833177.webp',
        ];
        foreach ($logoCandidates as $logoPath) {
            if (!empty($logoPath)) {
                $isUrl = filter_var($logoPath, FILTER_VALIDATE_URL);
                if ($isUrl || file_exists($logoPath)) {
                    $ext = strtolower(pathinfo($logoPath, PATHINFO_EXTENSION));
                    $mime = $ext === 'webp' ? 'image/webp' : ($ext === 'svg' ? 'image/svg+xml' : 'image/png');
                    $content = @file_get_contents($logoPath);
                    if ($content !== false) {
                        $pdfLogoDataUri = 'data:' . $mime . ';base64,' . base64_encode($content);
                        break;
                    }
                }
            }
        }

        $policyType = $policy->policy_type ?? 'company_policy';
        $isLeavePolicy = $policyType === 'leave_policy';
        $pages = \Modules\Essentials\Entities\PolicyTemplates::getTemplatePages($policyType);
        if (empty($pages)) {
            $pages = [$policy->content ?? ''];
        }
        $totalPages = count($pages);
        $totalPdfPages = $totalPages + ($isLeavePolicy ? 0 : 1);

        $signaturePath = null;
        if (isset($policy->signature_photo) && $policy->signature_photo && file_exists(public_path('uploads/policy_signatures/' . $policy->signature_photo))) {
            $signaturePath = public_path('uploads/policy_signatures/' . $policy->signature_photo);
        } elseif ($policy->user && $policy->user->signature_photo && file_exists(public_path('uploads/user_signatures/' . $policy->user->signature_photo))) {
            $signaturePath = public_path('uploads/user_signatures/' . $policy->user->signature_photo);
        }
        $signatureBase64 = null;
        if ($signaturePath && file_exists($signaturePath)) {
            $sigContent = @file_get_contents($signaturePath);
            if ($sigContent !== false) {
                $imageType = strtolower(pathinfo($signaturePath, PATHINFO_EXTENSION));
                $mimeType = ($imageType === 'jpg' || $imageType === 'jpeg') ? 'image/jpeg' : ('image/' . ($imageType ?: 'png'));
                $signatureBase64 = 'data:' . $mimeType . ';base64,' . base64_encode($sigContent);
            }
        }

        $companySignCandidates = [
            public_path('img/photo_6228677124919332429_x-removebg-preview.png'),
            'https://akalptechnomediasolutions.com/checkin/public/img/photo_6228677124919332429_x-removebg-preview.png',
        ];
        $companySignBase64 = null;
        foreach ($companySignCandidates as $companySignPath) {
            if (!empty($companySignPath)) {
                $isUrl = filter_var($companySignPath, FILTER_VALIDATE_URL);
                if ($isUrl || file_exists($companySignPath)) {
                    $companySignContent = @file_get_contents($companySignPath);
                    if ($companySignContent !== false) {
                        $companySignBase64 = 'data:image/png;base64,' . base64_encode($companySignContent);
                        break;
                    }
                }
            }
        }
    @endphp

    @foreach($pages as $pageIndex => $pageContent)
        <div class="pdf-page">
            <div class="letterhead">
                <div class="letterhead-content">
                    <div class="company-logo">
                        <div class="logo-image">
                            @if($pdfLogoDataUri)
                                <img src="{{ $pdfLogoDataUri }}" alt="AKALP Logo">
                            @else
                                <span class="logo-text">AKALP</span>
                            @endif
                        </div>
                    </div>
                    <div class="contact-info">
                        <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48Y2lyY2xlIGN4PSIxMiIgY3k9IjEyIiByPSIxMCIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjIiLz48cGF0aCBkPSJNMTIgNlYxMkwxNiAxNCIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjEuNSIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIi8+PC9zdmc+" alt="web"> www.akalptechnomediasolutions.com</p>
                        <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB4PSIyIiB5PSI0IiB3aWR0aD0iMjAiIGhlaWdodD0iMTYiIHJ4PSIyIiBzdHJva2U9IiM4QjE1MzgiIHN0cm9rZS13aWR0aD0iMiIvPjxwYXRoIGQ9Ik0yIDZMMTIgMTNMMjIgNiIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjIiIHN0cm9rZS1saW5lY2FwPSJyb3VuZCIgc3Ryb2tlLWxpbmVqb2luPSJyb3VuZCIvPjwvc3ZnPg==" alt="email"> akalptechnomediasolutions@gmail.com</p>
                        <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cGF0aCBkPSJNMyA5QzMgNS4xMzQwMSA2LjEzNDAxIDIgMTAgMkMxMy44NjYgMiAxNyA1LjEzNDAxIDE3IDlDMTcgMTQgMTAgMjIgMTAgMjJTMyAxNCAzIDlaIiBzdHJva2U9IiM4QjE1MzgiIHN0cm9rZS13aWR0aD0iMiIvPjxjaXJjbGUgY3g9IjEwIiBjeT0iOSIgcj0iMiIgZmlsbD0iIzhCMTUzOCIvPjwvc3ZnPg==" alt="phone"> +91 8085504485, +91 9826068413</p>
                    </div>
                </div>
            </div>

            <div class="content-wrapper">
                @if($pageIndex === 0)
                    <div class="header">
                        <h1>{{ $policy->title ?? 'Policy Document' }}</h1>
                    </div>
                @endif
                <div class="content">
                    {!! $pageContent !!}
                </div>
                @if($isLeavePolicy && $pageIndex === ($totalPages - 1))
                    <div class="ack-box" style="margin-top: 16px;">
                        I acknowledge that I have read and understood this Leave Policy and agree to comply with its terms and conditions.
                    </div>
                    <div class="signature-section" style="margin-top: 24px;">
                        <div class="signature-box">
                            <p><strong>Employee Signature</strong></p>
                            @if($signatureBase64)
                                <img src="{{ $signatureBase64 }}" alt="Signature" class="signature-image">
                            @else
                                <div style="height: 60px;"></div>
                            @endif
                            <div class="signature-line"></div>
                            <p>{{ $policy->user->first_name ?? 'Employee' }} {{ $policy->user->last_name ?? '' }}</p>
                            <p style="font-size: 9px; color: #666;">Date: {{ isset($policy->signed_date) && $policy->signed_date ? \Carbon\Carbon::parse($policy->signed_date)->format('d-m-Y') : '___________' }}</p>
                        </div>
                        <div class="signature-box">
                            <p><strong>Company Representative</strong></p>
                            @if($companySignBase64)
                                <img src="{{ $companySignBase64 }}" alt="Authorized Signatory" class="signature-image">
                            @else
                                <div style="height: 60px;"></div>
                            @endif
                            <div class="signature-line"></div>
                            <p>Authorized Signatory</p>
                            <p style="font-size: 9px; color: #666;">Date: ___________</p>
                        </div>
                    </div>
                @endif
                @if(!$isLeavePolicy)
                    <div class="ack-box">
                        I acknowledge that I have read this section of the policy.
                    </div>
                @endif
                <div class="page-number">Page {{ $pageIndex + 1 }} of {{ $totalPdfPages }}</div>
            </div>

            <div class="footer">
                <p>Address: 3rd Floor B5-B6 Platinum Plaza, Near Mata Mandir, Bhopal</p>
                <p>This is an official document. Generated on {{ now()->format('d-m-Y H:i:s') }}</p>
            </div>
        </div>
    @endforeach

    @if(!$isLeavePolicy)
    <div class="pdf-page last-page">
        <div class="letterhead">
            <div class="letterhead-content">
                <div class="company-logo">
                    <div class="logo-image">
                        @if($pdfLogoDataUri)
                            <img src="{{ $pdfLogoDataUri }}" alt="AKALP Logo">
                        @else
                            <span class="logo-text">AKALP</span>
                        @endif
                    </div>
                </div>
                <div class="contact-info">
                    <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48Y2lyY2xlIGN4PSIxMiIgY3k9IjEyIiByPSIxMCIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjIiLz48cGF0aCBkPSJNMTIgNlYxMkwxNiAxNCIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjEuNSIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIi8+PC9zdmc+" alt="web"> www.akalptechnomediasolutions.com</p>
                    <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB4PSIyIiB5PSI0IiB3aWR0aD0iMjAiIGhlaWdodD0iMTYiIHJ4PSIyIiBzdHJva2U9IiM4QjE1MzgiIHN0cm9rZS13aWR0aD0iMiIvPjxwYXRoIGQ9Ik0yIDZMMTIgMTNMMjIgNiIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjIiIHN0cm9rZS1saW5lY2FwPSJyb3VuZCIgc3Ryb2tlLWxpbmVqb2luPSJyb3VuZCIvPjwvc3ZnPg==" alt="email"> akalptechnomediasolutions@gmail.com</p>
                    <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cGF0aCBkPSJNMyA5QzMgNS4xMzQwMSA2LjEzNDAxIDIgMTAgMkMxMy44NjYgMiAxNyA1LjEzNDAxIDE3IDlDMTcgMTQgMTAgMjIgMTAgMjJTMyAxNCAzIDlaIiBzdHJva2U9IiM4QjE1MzgiIHN0cm9rZS13aWR0aD0iMiIvPjxjaXJjbGUgY3g9IjEwIiBjeT0iOSIgcj0iMiIgZmlsbD0iIzhCMTUzOCIvPjwvc3ZnPg==" alt="phone"> +91 8085504485, +91 9826068413</p>
                </div>
            </div>
        </div>

        <div class="content-wrapper">
            <div class="header">
                <h1>Employee Acknowledgment & Signature</h1>
            </div>
            <div class="signature-section">
                <div class="signature-box">
                    <p><strong>Employee Signature</strong></p>
                    @if($signatureBase64)
                        <img src="{{ $signatureBase64 }}" alt="Signature" class="signature-image">
                    @else
                        <div style="height: 60px;"></div>
                    @endif
                    <div class="signature-line"></div>
                    <p>{{ $policy->user->first_name ?? 'Employee' }} {{ $policy->user->last_name ?? '' }}</p>
                    <p style="font-size: 9px; color: #666;">Date: {{ isset($policy->signed_date) && $policy->signed_date ? \Carbon\Carbon::parse($policy->signed_date)->format('d-m-Y') : '___________' }}</p>
                </div>
                <div class="signature-box">
                    <p><strong>Company Representative</strong></p>
                    @if($companySignBase64)
                        <img src="{{ $companySignBase64 }}" alt="Authorized Signatory" class="signature-image">
                    @else
                        <div style="height: 60px;"></div>
                    @endif
                    <div class="signature-line"></div>
                    <p>Authorized Signatory</p>
                    <p style="font-size: 9px; color: #666;">Date: ___________</p>
                </div>
            </div>
            <div class="page-number">Page {{ $totalPdfPages }} of {{ $totalPdfPages }}</div>
        </div>

        <div class="footer">
            <p>Address: 3rd Floor B5-B6 Platinum Plaza, Near Mata Mandir, Bhopal</p>
            <p>This is an official document. Generated on {{ now()->format('d-m-Y H:i:s') }}@if($policy->id) | Policy ID: {{ $policy->id }}@endif</p>
        </div>
    </div>
    @endif
</body>
</html>
