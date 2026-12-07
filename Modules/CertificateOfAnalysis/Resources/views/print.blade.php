<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $coa->document_title }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 12px; color: #000; margin: 24px; }
        .coa-wrap { max-width: 720px; margin: 0 auto; }
        h1.company { text-align: center; font-size: 18px; margin: 0 0 8px 0; }
        h2.title { text-align: center; font-size: 15px; font-weight: bold; margin: 0 0 24px 0; }
        .field { margin-bottom: 12px; border-bottom: 1px dashed #999; padding-bottom: 4px; }
        .field label { font-weight: bold; display: inline-block; min-width: 140px; }
        .section-title { font-weight: bold; margin: 20px 0 10px 0; font-size: 13px; }
        table.results { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
        table.results th, table.results td { border: 1px solid #333; padding: 8px; text-align: left; }
        table.results th { background: #f0f0f0; }
        .coa-qr-block { text-align: center; margin: 20px 0 12px 0; }
        .coa-qr-block img { width: 140px; height: 140px; }
        .small { font-size: 11px; margin-top: 8px; }
        @media print {
            body { margin: 12px; }
            a { color: #000; text-decoration: none; }
        }
    </style>
</head>
<body>
<div class="coa-wrap">
    <h1 class="company">{{ $coa->company_name }}</h1>
    <h2 class="title">{{ $coa->document_title }}</h2>

    <div class="field"><label>@lang('certificate_of_analysis::lang.product_name'):</label> {{ $coa->product_name }}</div>
    <div class="field"><label>@lang('certificate_of_analysis::lang.batch_no'):</label> {{ $coa->batch_no ?: '—' }}</div>
    <div class="field"><label>@lang('certificate_of_analysis::lang.report_no'):</label> {{ $coa->report_no ?: '—' }}</div>
    <div class="field"><label>@lang('certificate_of_analysis::lang.report_date'):</label>
        @if($coa->report_date) @format_date($coa->report_date) @else — @endif
    </div>

    <div class="section-title">@lang('certificate_of_analysis::lang.key_results')</div>
    <table class="results">
        <thead>
            <tr>
                <th>@lang('certificate_of_analysis::lang.parameter')</th>
                <th>@lang('certificate_of_analysis::lang.specification')</th>
                <th>@lang('certificate_of_analysis::lang.result')</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($coa->key_results ?? [] as $r)
                <tr>
                    <td>{{ $r['parameter'] ?? '' }}</td>
                    <td>{{ $r['specification'] ?? '' }}</td>
                    <td>{{ $r['result'] ?? '' }}</td>
                </tr>
            @endforeach
            @if (empty($coa->key_results))
                <tr><td colspan="3">&nbsp;</td></tr>
            @endif
        </tbody>
    </table>

    @php
        $coa_print_url = \Illuminate\Support\Facades\URL::signedRoute(
            'certificate_of_analysis.public_print',
            ['certificate_of_analysis' => $coa->id]
        );
    @endphp
    <div class="coa-qr-block">
        <img src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&data={{ rawurlencode($coa_print_url) }}" alt="QR" width="140" height="140">
        <p class="small" style="margin-top:8px;"><strong>@lang('certificate_of_analysis::lang.scan_to_verify')</strong></p>
    </div>

    <p class="small">@lang('certificate_of_analysis::lang.digital_notice')</p>
    <p class="small"><strong>{{ $coa->footer_authorized_line }}</strong></p>
</div>

</body>
</html>
