<div class="col-md-12">
    @component('components.widget', ['class' => 'box-solid', 'title' => __( 'essentials::lang.leaves_summary_for_user', ['user' => $user->user_full_name] )])
        @if(!empty($probation_status['on_probation']))
            <div class="alert alert-warning" style="padding:8px 12px;margin-bottom:10px;font-size:12px;">
                <i class="fa fa-hourglass-half"></i> <strong>On Probation</strong> (until {{ $probation_status['probation_end_formatted'] ?? '' }}) — Casual Leave (CL) unlocks after confirmation.
            </div>
        @endif
        <div class="table-responsive table-condensed">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>@lang('essentials::lang.leave_type')</th>
                        @foreach($statuses as $status)
                            <th>
                                {{$status['name']}}
                            </th>
                        @endforeach
                        <th>@lang('essentials::lang.max_allowed_leaves')</th>
                        <th style="background-color: rgba(37, 99, 235, 0.14); font-weight: bold;">
                            <i class="fa fa-calendar-check"></i> @lang('essentials::lang.remaining')
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $total_paid_max = 0;
                        $total_paid_remaining = 0;
                    @endphp
                    @foreach($leave_types as $leave_type)
                        @php
                            $meta = $leave_type_meta[$leave_type->id] ?? ['display_mode' => 'quota', 'is_paid' => (bool)($leave_type->is_paid ?? 1), 'badge' => '', 'policy_note' => ''];
                            $isQuota = ($meta['display_mode'] === 'quota' && !empty($leave_type->max_leave_count));
                            $remVal = $remaining_leaves[$leave_type->id] ?? null;
                            if ($isQuota && !empty($meta['is_paid'])) {
                                $effMax = (!empty($probation_status['on_probation']) && !empty($meta['requires_confirmation'])) ? 0 : (int) $leave_type->max_leave_count;
                                $total_paid_max += $effMax;
                                if (is_numeric($remVal)) {
                                    $total_paid_remaining += (int) $remVal;
                                }
                            }
                        @endphp
                        <tr>
                            <th>
                                {{$leave_type->leave_type}}
                                @if(!empty($meta['badge']))
                                    <span class="label {{ !empty($meta['is_paid']) ? 'label-success' : 'label-default' }}" style="font-size:10px;margin-left:5px;">{{ $meta['badge'] }}</span>
                                @endif
                                @if(!empty($meta['policy_note']))
                                    <div style="font-size:11px;font-weight:400;opacity:0.8;">{{ $meta['policy_note'] }}</div>
                                @endif
                            </th>
                            @foreach($statuses as $k => $v)
                                <td>
                                    @if(!empty($leaves_summary[$leave_type->id][$k]))
                                        {{$leaves_summary[$leave_type->id][$k]}} @lang('lang_v1.days')
                                    @else
                                        0
                                    @endif
                                </td>
                            @endforeach
                            <td>
                                @if($isQuota)
                                    {{$leave_type->max_leave_count}} @lang('lang_v1.days') / Year
                                    @if(!empty($leave_type->frequency_limit_enabled) && ($leave_type->frequency_limit_interval ?? '') === '2_months')
                                        <div style="font-size:11px;opacity:0.8;">(Max {{ $leave_type->frequency_limit_count ?: 1 }} day / 2 months)</div>
                                    @endif
                                @else
                                    <span style="opacity:0.8;">{{ $meta['display_mode'] === 'comp_off' ? 'Prior Approval' : 'Unpaid (LWP)' }}</span>
                                @endif
                            </td>
                            <td style="background-color: rgba(124, 58, 237, 0.08); font-weight: bold;">
                                @if($isQuota && is_numeric($remVal))
                                    @if($remVal >= 4)
                                        <span style="color: #22c55e;">
                                            <i class="fa fa-check-circle"></i> {{$remVal}} @lang('lang_v1.days')
                                        </span>
                                    @elseif($remVal > 0)
                                        <span style="color: #f59e0b;">
                                            <i class="fa fa-exclamation-triangle"></i> {{$remVal}} @lang('lang_v1.days')
                                        </span>
                                    @else
                                        <span style="color: #ef4444;">
                                            <i class="fa fa-times-circle"></i> 0 @lang('lang_v1.days')
                                        </span>
                                    @endif
                                @else
                                    <span style="opacity: 0.85;">{{ $remVal ?? 'Policy Based' }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    <tr>
                        <th>@lang('sale.total') <small style="font-weight:400;opacity:0.8;">(Casual Leave Entitlement)</small></th>
                        @foreach($status_summary as $count)
                            <td>{{$count}} @lang('lang_v1.days')</td>
                        @endforeach
                        <td style="background-color: rgba(100, 116, 139, 0.12); font-weight: bold;">
                            {{$total_paid_max}} @lang('lang_v1.days')
                        </td>
                        <td style="background-color: rgba(34, 197, 94, 0.14); font-weight: bold; color: #22c55e;">
                            <i class="fa fa-calendar-check"></i> {{$total_paid_remaining}} / {{$total_paid_max}} @lang('lang_v1.days')
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    @endcomponent
</div>
