@if(!empty($balance) && count($balance) > 0)
<div class="col-md-12">
    @component('components.widget', ['class' => 'box-info', 'title' => '<i class="fa fa-calendar-check"></i> ' . __('essentials::lang.leave_remaining') . ' - <span id="balance_user_name">' . e($user_name) . '</span>'])
        @slot('tool')
            <div class="box-tools" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                @if(!empty($paid_summary))
                    <span class="label label-primary" style="font-size:12px;padding:5px 9px;">
                        Casual Leave ({{ $paid_summary['year'] ?? date('Y') }}): {{ $paid_summary['total_remaining'] ?? 0 }} / {{ $paid_summary['total_entitled'] ?? 6 }} Days Left
                    </span>
                @endif
                @if(!empty($probation_status['on_probation']))
                    <span class="label label-warning" style="font-size:12px;padding:5px 9px;">
                        <i class="fa fa-hourglass-half"></i> Probation (Till {{ $probation_status['probation_end_formatted'] ?? '' }} — LWP Only)
                    </span>
                @else
                    <span class="label label-success" style="font-size:12px;padding:5px 9px;">
                        <i class="fa fa-check-circle"></i> Confirmed Employee (6 CL / Year)
                    </span>
                @endif
                <a href="{{ url('hrm/policy') }}" target="_blank" class="btn btn-xs btn-default">
                    <i class="fa fa-file-text-o"></i> Leave Policy
                </a>
            </div>
        @endslot

        @if(!empty($probation_status['on_probation']))
            <div class="alert alert-warning" style="margin-bottom: 12px; padding: 8px 12px;">
                <i class="fa fa-exclamation-triangle"></i>
                <strong>Probation Policy:</strong> No casual leave (CL) is permitted during the first 3 months of employment (probation ends <strong>{{ $probation_status['probation_end_formatted'] ?? '' }}</strong>). Any leave during probation must be applied under <strong>Leave Without Pay (LWP)</strong>.
            </div>
        @endif

        <div class="row">
            @foreach($balance as $balance_item)
            @php
                $mode = $balance_item['display_mode'] ?? 'quota';
                $isQuota = ($mode === 'quota' && is_numeric($balance_item['remaining']));
                if ($isQuota) {
                    $rem = (int) $balance_item['remaining'];
                    $max = (int) ($balance_item['max_allowed'] ?: 1);
                    $iconBg = $rem >= 4 ? '#22c55e' : ($rem > 0 ? '#f59e0b' : '#ef4444');
                    $numColor = $iconBg;
                    $iconClass = 'fa-calendar-check-o';
                } elseif ($mode === 'comp_off') {
                    $iconBg = '#3b82f6';
                    $numColor = '#3b82f6';
                    $iconClass = 'fa-exchange';
                } elseif ($mode === 'sick') {
                    $iconBg = '#f59e0b';
                    $numColor = '#f59e0b';
                    $iconClass = 'fa-medkit';
                } else {
                    $iconBg = '#64748b';
                    $numColor = '#94a3b8';
                    $iconClass = 'fa-calendar-times-o';
                }
            @endphp
            <div class="col-md-4 col-sm-6">
                <div class="info-box" style="margin-bottom: 12px; min-height: 108px;">
                    <span class="info-box-icon" style="background-color: {{ $iconBg }}; min-height: 108px; line-height: 108px;">
                        <i class="fa {{ $iconClass }}"></i>
                    </span>
                    <div class="info-box-content" style="padding: 8px 10px;">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;">
                            <span class="info-box-text" style="font-weight:700;text-transform:uppercase;font-size:12px;">
                                {{ $balance_item['leave_type'] }}
                            </span>
                            @if(!empty($balance_item['badge']))
                                <span class="label {{ !empty($balance_item['is_paid']) ? 'label-success' : 'label-default' }}" style="font-size:10px;">
                                    {{ $balance_item['badge'] }}
                                </span>
                            @endif
                        </div>

                        <span class="info-box-number" style="font-size: 16px; margin-top: 3px;">
                            @if($isQuota)
                                <span style="color: {{ $numColor }}; font-weight: 700;">
                                    {{ $balance_item['remaining'] }} @lang('lang_v1.days')
                                </span>
                                @if(isset($balance_item['current_window_limit']) && $balance_item['current_window_limit'] !== null)
                                    <small style="font-size:11px;font-weight:500;opacity:0.85;margin-left:4px;">
                                        ({{ $balance_item['current_window_label'] }}: {{ $balance_item['current_window_used'] }}/{{ $balance_item['current_window_limit'] }} used)
                                    </small>
                                @endif
                            @else
                                <span style="color: {{ $numColor }}; font-weight: 600; font-size: 14px;">
                                    {{ $balance_item['remaining'] }}
                                </span>
                            @endif
                        </span>

                        <div class="progress" style="height: 4px; margin: 5px 0;">
                            @if($isQuota && is_numeric($balance_item['max_allowed']))
                                @php
                                    $percentage = $balance_item['max_allowed'] > 0 ? (($balance_item['remaining'] / $balance_item['max_allowed']) * 100) : 0;
                                @endphp
                                <div class="progress-bar" style="width: {{ $percentage }}%; background-color: {{ $iconBg }};"></div>
                            @else
                                <div class="progress-bar" style="width: 100%; background-color: {{ $iconBg }}; opacity: 0.45;"></div>
                            @endif
                        </div>

                        <span class="progress-description" style="font-size: 11px; opacity: 0.85; white-space: normal; line-height: 1.35;">
                            @if($isQuota)
                                Used: <strong>{{ $balance_item['used'] }}</strong> / {{ $balance_item['max_allowed'] }} @lang('lang_v1.days')
                                @if(isset($balance_item['accrued']) && $balance_item['accrued'] !== null)
                                    &bull; Accrued: <strong>{{ $balance_item['accrued'] }}/6</strong>
                                @endif
                            @else
                                Used ({{ date('Y') }}): <strong>{{ $balance_item['used'] }}</strong> @lang('lang_v1.days')
                            @endif
                            @if(!empty($balance_item['policy_note']))
                                <br><span style="opacity:0.8;">{{ $balance_item['policy_note'] }}</span>
                            @endif
                        </span>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    @endcomponent
</div>
@else
<div class="col-md-12">
    @component('components.widget', ['class' => 'box-warning', 'title' => '<i class="fa fa-info-circle"></i> ' . __('essentials::lang.leave_remaining')])
        <div class="alert alert-info" style="margin-bottom:0;">
            <i class="fa fa-info-circle"></i> 
            @if(empty($user_name))
                Please select an employee to view leave balance.
            @else
                No leave types configured or no leave data available for <strong>{{ $user_name }}</strong>.
            @endif
        </div>
    @endcomponent
</div>
@endif
