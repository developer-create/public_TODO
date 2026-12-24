@php
    $emp = $payroll->transaction_for;
    $companyName = ($business->name ?? null) ?: (Session::get('business.name') ?? '');
    $loc = $company_location ?? $location ?? null;

    // Build clean Company Address, Phone, Email
    $companyAddrParts = [];
    if ($loc) {
        foreach ([$loc->landmark ?? null, $loc->city ?? null, $loc->state ?? null, $loc->country ?? null, $loc->zip_code ?? null] as $p) {
            $p = trim((string) $p);
            if ($p !== '') {
                $companyAddrParts[] = $p;
            }
        }
    }
    $companyAddress = ! empty($companyAddrParts)
        ? implode(', ', $companyAddrParts)
        : trim(preg_replace('/^\s*,\s*/', '', preg_replace('/\s+/', ' ', strip_tags((string) (Session::get('business.business_address') ?? '')))));
    $companyPhone = trim((string) (($loc->mobile ?? '') ?: ($loc->alternate_number ?? '')));
    $companyEmail = trim((string) ($loc->email ?? ''));

    // Build Employee Information from DB if available
    $empName = trim((string) ($emp->user_full_name ?? ''));
    $empAddress = trim((string) (($emp->current_address ?? '') ?: ($emp->permanent_address ?? '')));
    $empPhone = trim((string) (($emp->contact_number ?? '') ?: ($emp->alt_number ?? '')));
    $empEmail = trim((string) ($emp->email ?? ''));
    $empDept = trim((string) ($department->name ?? ''));
    $empDesig = trim((string) ($designation->name ?? ''));
    $empBankName = trim((string) ($bank_details['bank_name'] ?? ''));
    $empBankAcc = trim((string) ($bank_details['account_number'] ?? ''));
    $empBankIfsc = trim((string) ($bank_details['bank_code'] ?? ''));

    // Build structured Earnings rows (matching standard Salary Slip format + dynamic allowances)
    $earningsRows = [];
    $basicLabel = ! empty($payroll_earnings['show_basic_performance_label']) ? 'Basic (Basic + Performance)' : 'Basic';
    $earningsRows[] = [
        'label' => $basicLabel,
        'amount' => (float) ($payroll_earnings['payslip_salary_amount'] ?? 0),
    ];

    $allowNames = $payroll_earnings['filtered_allowances']['allowance_names'] ?? [];
    $allowAmounts = $payroll_earnings['filtered_allowances']['allowance_amounts'] ?? [];
    foreach ($allowNames as $k => $aName) {
        $aName = trim((string) $aName);
        $aAmt = isset($allowAmounts[$k]) ? (float) $allowAmounts[$k] : 0;
        if ($aName !== '' || $aAmt > 0) {
            $earningsRows[] = [
                'label' => $aName !== '' ? $aName : 'Other Earnings',
                'amount' => $aAmt,
            ];
        }
    }

    // Build structured Deductions rows
    $deductionRows = [];
    $totalDeduction = 0.0;
    $dedNames = $deductions['deduction_names'] ?? [];
    $dedAmounts = $deductions['deduction_amounts'] ?? [];
    foreach ($dedNames as $k => $dName) {
        $dName = trim((string) $dName);
        $dAmt = isset($dedAmounts[$k]) ? (float) $dedAmounts[$k] : 0;
        if ($dName !== '' && $dAmt > 0) {
            $deductionRows[] = [
                'label' => $dName,
                'amount' => $dAmt,
            ];
            $totalDeduction += $dAmt;
        }
    }

    // Pad default deduction labels if none exist so the format stays clean & balanced
    if (empty($deductionRows)) {
        $defaultDeductionLabels = ['Provident Fund', 'ESI', 'Professional Tax', 'Salary Advance', 'TDS', 'Other Deduction'];
        foreach ($defaultDeductionLabels as $lbl) {
            $deductionRows[] = ['label' => $lbl, 'amount' => null];
        }
    }

    $maxRows = max(count($earningsRows), count($deductionRows), 6);
    $totalEarnings = (float) ($payroll_earnings['total_earnings'] ?? 0);
    $netPay = $totalEarnings - $totalDeduction;
@endphp

<div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
        <div class="modal-header no-print">
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
            <h4 class="modal-title no-print">
                {!! __('essentials::lang.payroll_of_employee', ['employee' => $empName, 'date' => $month_name . ' ' . $year]) !!}
            </h4>
        </div>

        <div class="modal-body" style="padding: 18px;">
            <style type="text/css">
                /* Always render Salary Slip as crisp printable white sheet in both Light & Dark Mode */
                .akalp-slip-sheet,
                html.akalp-dark .akalp-slip-sheet {
                    background: #ffffff !important;
                    color: #111827 !important;
                    border: 2px solid #1e293b !important;
                    font-family: 'Segoe UI', Arial, sans-serif;
                    font-size: 13px;
                    line-height: 1.45;
                    overflow: hidden;
                }
                .akalp-slip-sheet *,
                html.akalp-dark .akalp-slip-sheet * {
                    color: #111827 !important;
                    box-shadow: none !important;
                }
                .akalp-slip-sheet .slip-top-bar,
                html.akalp-dark .akalp-slip-sheet .slip-top-bar {
                    background: #4a86e8 !important;
                    padding: 10px 16px;
                    text-align: center;
                    border-bottom: 1.5px solid #1e293b;
                }
                .akalp-slip-sheet .slip-top-title,
                html.akalp-dark .akalp-slip-sheet .slip-top-title {
                    color: #ffffff !important;
                    font-size: 22px;
                    font-weight: 800;
                    letter-spacing: 0.02em;
                    line-height: 1.2;
                }
                .akalp-slip-sheet .slip-top-sub,
                html.akalp-dark .akalp-slip-sheet .slip-top-sub {
                    color: #eff6ff !important;
                    font-size: 12px;
                    font-weight: 600;
                    margin-top: 2px;
                }
                .akalp-slip-sheet .slip-section-bar,
                html.akalp-dark .akalp-slip-sheet .slip-section-bar {
                    background: #a4c2f4 !important;
                    color: #0f172a !important;
                    text-align: center;
                    font-weight: 700;
                    font-size: 14px;
                    padding: 5px 10px;
                    border-bottom: 1px solid #334155;
                }
                .akalp-slip-sheet .slip-company-box {
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    gap: 16px;
                    padding: 12px 14px;
                    background: #ffffff !important;
                    border-bottom: 1px solid #334155;
                }
                .akalp-slip-sheet .slip-company-details {
                    flex: 1;
                    min-width: 0;
                }
                .akalp-slip-sheet .slip-logo-box {
                    width: 150px;
                    min-height: 68px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    flex-shrink: 0;
                    padding: 4px;
                }
                .akalp-slip-sheet .slip-logo-box img {
                    max-width: 145px;
                    max-height: 68px;
                    object-fit: contain;
                }
                .akalp-slip-sheet .slip-logo-placeholder {
                    width: 100%;
                    padding: 8px;
                    text-align: center;
                    background: #a4c2f4 !important;
                    border: 2px solid #4a86e8 !important;
                }
                .akalp-slip-sheet .slip-logo-placeholder small,
                .akalp-slip-sheet .slip-logo-placeholder strong {
                    display: block;
                    color: #ffffff !important;
                    line-height: 1.25;
                }
                .akalp-slip-sheet .slip-emp-grid {
                    display: flex;
                    flex-wrap: wrap;
                    gap: 12px;
                    padding: 10px 14px;
                    background: #ffffff !important;
                    border-bottom: 1.5px solid #1e293b;
                }
                .akalp-slip-sheet .slip-emp-col {
                    flex: 1;
                    min-width: 240px;
                }
                .akalp-slip-sheet .slip-info-line {
                    margin-bottom: 4px;
                    font-size: 12.5px;
                }
                .akalp-slip-sheet .slip-lbl {
                    font-weight: 600;
                    color: #1e293b !important;
                }
                .akalp-slip-sheet .slip-val {
                    color: #111827 !important;
                }
                .akalp-slip-sheet .slip-table {
                    width: 100%;
                    border-collapse: collapse;
                    background: #ffffff !important;
                    margin: 0 !important;
                }
                .akalp-slip-sheet .slip-table th,
                html.akalp-dark .akalp-slip-sheet .slip-table th {
                    background: #a4c2f4 !important;
                    color: #0f172a !important;
                    font-weight: 700;
                    font-size: 13.5px;
                    text-align: center;
                    padding: 6px 8px;
                    border: 1px solid #334155 !important;
                }
                .akalp-slip-sheet .slip-table td,
                html.akalp-dark .akalp-slip-sheet .slip-table td {
                    background: #ffffff !important;
                    color: #111827 !important;
                    padding: 5px 10px;
                    border: 1px solid #334155 !important;
                    height: 28px;
                    font-size: 12.5px;
                }
                .akalp-slip-sheet .slip-td-name {
                    text-align: center;
                }
                .akalp-slip-sheet .slip-td-amt {
                    text-align: right;
                    font-variant-numeric: tabular-nums;
                }
                .akalp-slip-sheet .slip-total-row td,
                html.akalp-dark .akalp-slip-sheet .slip-total-row td {
                    background: #f8fafc !important;
                    font-weight: 700;
                }
                .akalp-slip-sheet .slip-netpay-row td,
                html.akalp-dark .akalp-slip-sheet .slip-netpay-row td {
                    background: #a4c2f4 !important;
                    color: #0f172a !important;
                    padding: 9px 10px;
                    font-size: 13.5px;
                    border-top: 1.5px solid #1e293b !important;
                    border-bottom: 1.5px solid #1e293b !important;
                }
                .akalp-slip-sheet .slip-netpay-lbl {
                    text-align: center;
                }
                .akalp-slip-sheet .slip-netpay-val {
                    text-align: right;
                    font-size: 14px;
                }
                .akalp-slip-sheet .slip-inwords-cell {
                    text-align: left;
                }
                .akalp-slip-sheet .slip-note-row {
                    padding: 6px 12px;
                    font-size: 12px;
                    background: #ffffff !important;
                    border-bottom: 1px solid #cbd5e1;
                }
                .akalp-slip-sheet .slip-spacer {
                    height: 18px;
                    background: #ffffff !important;
                }
                .akalp-slip-sheet .slip-sign-bar,
                html.akalp-dark .akalp-slip-sheet .slip-sign-bar {
                    display: flex;
                    background: #a4c2f4 !important;
                    border-top: 1.5px solid #1e293b;
                }
                .akalp-slip-sheet .slip-sign-col {
                    flex: 1;
                    padding: 16px 12px;
                    font-size: 13px;
                    display: flex;
                    align-items: center;
                    gap: 6px;
                }
                .akalp-slip-sheet .slip-sign-right {
                    border-left: 1px solid #334155;
                }
                @media print {
                    @page {
                        size: A4 portrait;
                        margin: 10mm;
                    }
                    .akalp-slip-sheet,
                    .akalp-slip-sheet * {
                        -webkit-print-color-adjust: exact !important;
                        print-color-adjust: exact !important;
                        color-adjust: exact !important;
                    }
                    .akalp-slip-sheet {
                        width: 100% !important;
                        background: #ffffff !important;
                        border: 2px solid #1e293b !important;
                    }
                    .akalp-slip-sheet .slip-top-bar {
                        background: #4a86e8 !important;
                        border-bottom: 1.5px solid #1e293b !important;
                    }
                    .akalp-slip-sheet .slip-top-bar .slip-top-title {
                        color: #ffffff !important;
                    }
                    .akalp-slip-sheet .slip-top-bar .slip-top-sub {
                        color: #eff6ff !important;
                    }
                    .akalp-slip-sheet .slip-section-bar,
                    .akalp-slip-sheet .slip-table th,
                    .akalp-slip-sheet .slip-netpay-row td,
                    .akalp-slip-sheet .slip-sign-bar,
                    .akalp-slip-sheet .slip-logo-placeholder {
                        background: #a4c2f4 !important;
                        color: #0f172a !important;
                    }
                    .akalp-slip-sheet .slip-total-row td {
                        background: #f8fafc !important;
                    }
                    .akalp-slip-sheet .slip-company-box {
                        display: flex !important;
                        flex-wrap: nowrap !important;
                        align-items: center !important;
                        justify-content: space-between !important;
                        background: #ffffff !important;
                        border-bottom: 1px solid #334155 !important;
                    }
                    .akalp-slip-sheet .slip-logo-box {
                        width: 150px !important;
                        flex: 0 0 150px !important;
                    }
                    .akalp-slip-sheet .slip-logo-box img {
                        max-width: 145px !important;
                        max-height: 68px !important;
                        width: auto !important;
                        height: auto !important;
                    }
                    .akalp-slip-sheet .slip-emp-grid {
                        display: flex !important;
                        flex-wrap: nowrap !important;
                        background: #ffffff !important;
                        border-bottom: 1.5px solid #1e293b !important;
                    }
                    .akalp-slip-sheet .slip-emp-col {
                        flex: 1 1 50% !important;
                        min-width: 0 !important;
                    }
                    .akalp-slip-sheet .slip-table th,
                    .akalp-slip-sheet .slip-table td {
                        border: 1px solid #334155 !important;
                    }
                    .akalp-slip-sheet .slip-sign-bar {
                        display: flex !important;
                        flex-wrap: nowrap !important;
                        border-top: 1.5px solid #1e293b !important;
                    }
                    .akalp-slip-sheet .slip-sign-col {
                        flex: 1 1 50% !important;
                    }
                    .akalp-slip-sheet .slip-sign-right {
                        border-left: 1px solid #334155 !important;
                    }
                }
            </style>
            <div class="akalp-slip-sheet" id="payroll-view">
                <!-- Top Royal Blue Title Bar -->
                <div class="slip-top-bar">
                    <div class="slip-top-title">Salary Slip</div>
                    <div class="slip-top-sub">{{ $month_name }} {{ $year }}</div>
                </div>

                <!-- Company Information Header -->
                <div class="slip-section-bar">Company Information</div>
                <div class="slip-company-box">
                    <div class="slip-company-details">
                        <div class="slip-info-line">
                            <span class="slip-lbl">Company Name :</span>
                            <span class="slip-val">{{ $companyName ?: '-' }}</span>
                        </div>
                        <div class="slip-info-line">
                            <span class="slip-lbl">Company Address :</span>
                            <span class="slip-val">{{ $companyAddress ?: '-' }}</span>
                        </div>
                        <div class="slip-info-line">
                            <span class="slip-lbl">Company Phone no :</span>
                            <span class="slip-val">{{ $companyPhone ?: '-' }}</span>
                        </div>
                        <div class="slip-info-line">
                            <span class="slip-lbl">Company Email Address :</span>
                            <span class="slip-val">{{ $companyEmail ?: '-' }}</span>
                        </div>
                    </div>
                    <div class="slip-logo-box">
                        @if(!empty($payroll_logo_url))
                            <img src="{{ $payroll_logo_url }}" alt="Company Logo">
                        @else
                            <div class="slip-logo-placeholder">
                                <small>COMPANY</small>
                                <strong>LOGO</strong>
                                <small>HERE</small>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Employee Information Header -->
                <div class="slip-section-bar">Employee Information</div>
                <div class="slip-emp-grid">
                    <div class="slip-emp-col">
                        <div class="slip-info-line">
                            <span class="slip-lbl">Employee Name :</span>
                            <span class="slip-val"><strong>{{ $empName ?: '-' }}</strong></span>
                        </div>
                        <div class="slip-info-line">
                            <span class="slip-lbl">Employee Address :</span>
                            <span class="slip-val">{{ $empAddress ?: '-' }}</span>
                        </div>
                        <div class="slip-info-line">
                            <span class="slip-lbl">Employee Phone no :</span>
                            <span class="slip-val">{{ $empPhone ?: '-' }}</span>
                        </div>
                        <div class="slip-info-line">
                            <span class="slip-lbl">Employee Email ID :</span>
                            <span class="slip-val">{{ $empEmail ?: '-' }}</span>
                        </div>
                    </div>
                    <div class="slip-emp-col slip-emp-col-right">
                        <div class="slip-info-line">
                            <span class="slip-lbl">Department :</span>
                            <span class="slip-val">{{ $empDept ?: '-' }}</span>
                        </div>
                        <div class="slip-info-line">
                            <span class="slip-lbl">Designation :</span>
                            <span class="slip-val">{{ $empDesig ?: '-' }}</span>
                        </div>
                        <div class="slip-info-line">
                            <span class="slip-lbl">Attendance :</span>
                            <span class="slip-val">
                                Working: <strong>{{ $total_working_days ?? 0 }}</strong> |
                                Present: <strong>{{ $total_days_present ?? 0 }}</strong> |
                                Holidays: <strong>{{ $total_holidays ?? 0 }}</strong> |
                                Absent: <strong>{{ $total_absent ?? 0 }}</strong>
                            </span>
                        </div>
                        @if($empBankName !== '' || $empBankAcc !== '')
                            <div class="slip-info-line">
                                <span class="slip-lbl">Bank Details :</span>
                                <span class="slip-val">
                                    {{ $empBankName }}@if($empBankAcc !== '') &bull; A/C: {{ $empBankAcc }}@endif @if($empBankIfsc !== '') &bull; IFSC: {{ $empBankIfsc }}@endif
                                </span>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- 4-Column Earnings & Deductions Grid -->
                <table class="slip-table">
                    <thead>
                        <tr>
                            <th style="width: 32%;">Earnings</th>
                            <th style="width: 18%;">Amount</th>
                            <th style="width: 32%;">Deductions</th>
                            <th style="width: 18%;">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @for($i = 0; $i < $maxRows; $i++)
                            @php
                                $eRow = $earningsRows[$i] ?? null;
                                $dRow = $deductionRows[$i] ?? null;
                            @endphp
                            <tr>
                                <td class="slip-td-name">{{ $eRow ? $eRow['label'] : '' }}</td>
                                <td class="slip-td-amt">
                                    @if($eRow && $eRow['amount'] !== null)
                                        <span class="display_currency" data-currency_symbol="true">{{ $eRow['amount'] }}</span>
                                    @endif
                                </td>
                                <td class="slip-td-name">{{ $dRow ? $dRow['label'] : '' }}</td>
                                <td class="slip-td-amt">
                                    @if($dRow && $dRow['amount'] !== null)
                                        <span class="display_currency" data-currency_symbol="true">{{ $dRow['amount'] }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endfor
                        <tr class="slip-total-row">
                            <td class="slip-td-name"><strong>Total Earnings</strong></td>
                            <td class="slip-td-amt">
                                <strong><span class="display_currency" data-currency_symbol="true">{{ $totalEarnings }}</span></strong>
                            </td>
                            <td class="slip-td-name"><strong>Total Deductions</strong></td>
                            <td class="slip-td-amt">
                                <strong><span class="display_currency" data-currency_symbol="true">{{ $totalDeduction }}</span></strong>
                            </td>
                        </tr>
                        <tr class="slip-netpay-row">
                            <td class="slip-netpay-lbl"><strong>Net Pay</strong></td>
                            <td class="slip-netpay-val">
                                <strong><span class="display_currency" data-currency_symbol="true">{{ $netPay }}</span></strong>
                            </td>
                            <td colspan="2" class="slip-inwords-cell">
                                <strong>In Words :</strong> {{ ucfirst($final_total_in_words) }}
                            </td>
                        </tr>
                    </tbody>
                </table>

                @if(!empty($payroll->staff_note))
                    <div class="slip-note-row">
                        <strong>Note :</strong> {{ $payroll->staff_note }}
                    </div>
                @endif

                <div class="slip-spacer"></div>

                <!-- Bottom Signature Bar -->
                <div class="slip-sign-bar">
                    <div class="slip-sign-col">
                        <strong>Prepared By :</strong>
                        <span>{{ $prepared_by_name ?: 'HR / Accounts' }}</span>
                    </div>
                    <div class="slip-sign-col slip-sign-right">
                        <strong>Received By :</strong>
                        <span>{{ $empName }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal-footer no-print">
            <button type="button" class="btn btn-primary" aria-label="Print" onclick="$(this).closest('div.modal-content').find('.modal-body').printThis({ importCSS: true, importStyle: true, printDelay: 250 });">
                <i class="fa fa-print"></i> @lang('messages.print')
            </button>
            <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.close')</button>
        </div>
    </div>
</div>
