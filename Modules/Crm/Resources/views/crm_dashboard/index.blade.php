@extends('layouts.app')

@section('title', __('crm::lang.crm'))

@section('content')

@include('crm::layouts.nav')

<section class="content no-print">
    <div class="row">
        @if(auth()->user()->can('crm.access_all_schedule') || auth()->user()->can('crm.access_own_schedule'))
            <div class="col-md-3">
                <a href="{{action([\Modules\Crm\Http\Controllers\ScheduleController::class, 'index'], ['start_date_time' => \Carbon::now()->format('Y-m-d'), 'end_date_time' => \Carbon::now()->format('Y-m-d')])}}" style="text-decoration: none;">
                    <div class="info-box crm-info-box">
                        <span class="info-box-icon bg-gradient-blue"><i class="fas fa-calendar-check"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted">{{ __('crm::lang.todays_followups') }}</span>
                            <span class="info-box-number text-primary">{{$todays_followups}}</span>
                        </div>
                    </div>
                </a>
            </div>
        @endif

        @if(auth()->user()->can('crm.access_all_leads') || auth()->user()->can('crm.access_own_leads'))
            <div class="col-md-3">
                <a href="{{action([\Modules\Crm\Http\Controllers\LeadController::class, 'index'])}}" style="text-decoration: none;">
                    <div class="info-box crm-info-box">
                        <span class="info-box-icon bg-gradient-green"><i class="fas fa-user-check"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted">
                                @if(auth()->user()->can('crm.access_all_leads'))
                                    {{ __('crm::lang.total_leads') }}
                                @else
                                    {{ __('crm::lang.my_leads') }}
                                @endif
                            </span>
                            <span class="info-box-number text-success">{{$my_leads}}</span>
                        </div>
                    </div>
                </a>
            </div>
        @endif

        <div class="col-md-3">
            <a href="{{action([\Modules\Crm\Http\Controllers\ReportController::class, 'index'])}}" style="text-decoration: none;">
                <div class="info-box crm-info-box">
                    <span class="info-box-icon bg-gradient-orange"><i class="fas fa-exchange-alt"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text text-muted">
                            @if(auth()->user()->can('crm.access_all_leads'))
                                {{ __('crm::lang.total_leads_to_customer_conversion') }}
                            @else
                                {{ __('crm::lang.my_leads_to_customer_conversion') }}
                            @endif
                        </span>
                        <span class="info-box-number text-warning">{{$my_conversion}}</span>
                    </div>
                </div>
            </a>
        </div>

        @if($is_admin)
            <div class="col-md-3">
                <a href="{{action([\App\Http\Controllers\ContactController::class, 'index'], ['type' => 'customer'])}}" style="text-decoration: none;">
                    <div class="info-box crm-info-box">
                        <span class="info-box-icon bg-gradient-purple"><i class="fas fa-user-friends"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted">{{ __('lang_v1.customers') }}</span>
                            <span class="info-box-number text-purple" style="color: #9368e9;">{{$total_customers}}</span>
                        </div>
                    </div>
                </a>
            </div>
        @endif
    </div>

    <!-- Charts Row -->
    <div class="row">
        <div class="col-md-6">
            <div class="crm-box">
                <div class="crm-box-header">
                    <h3 class="crm-box-title"><i class="fas fa-chart-pie"></i> Leads by Source</h3>
                </div>
                <div id="source_chart" class="chart-container"></div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="crm-box">
                <div class="crm-box-header">
                    <h3 class="crm-box-title"><i class="fas fa-chart-bar"></i> Leads by Life Stage</h3>
                </div>
                <div id="life_stage_chart" class="chart-container"></div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Tables column -->
        <div class="col-md-8">
            <div class="crm-box">
                <div class="crm-box-header">
                    <h3 class="crm-box-title"><i class="fas fa-list-alt"></i> Source Analysis</h3>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="bg-light">
                            <tr>
                                <th>{{ __('crm::lang.sources') }}</th>
                                <th>{{ __('sale.total') }}</th>
                                <th>{{ __('crm::lang.conversion') }}</th>
                                <th>Progress</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($sources as $source)
                                @php
                                    $count = !empty($leads_count_by_source[$source->id]) ? $leads_count_by_source[$source->id]['count'] : 0;
                                    $conv = '0%';
                                    $conv_num = 0;
                                    if(!empty($customers_count_by_source[$source->id]) && !empty($contacts_count_by_source[$source->id])){
                                        $conv_num = round(($customers_count_by_source[$source->id]['count']/$contacts_count_by_source[$source->id]['count']) * 100, 1);
                                        $conv = $conv_num . '%';
                                    }
                                @endphp
                                <tr>
                                    <td>{{$source->name}}</td>
                                    <td><span class="label label-primary">{{$count}}</span></td>
                                    <td><strong>{{$conv}}</strong></td>
                                    <td width="150px">
                                        <div class="progress progress-xs" style="margin-top: 5px;">
                                            <div class="progress-bar progress-bar-aqua" style="width: {{$conv_num}}%"></div>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="crm-box">
                <div class="crm-box-header">
                    <h3 class="crm-box-title"><i class="fas fa-birthday-cake"></i> @lang('crm::lang.birthdays')</h3>
                    <a data-href="{{action([\Modules\Crm\Http\Controllers\CampaignController::class, 'create'])}}" class="btn btn-primary btn-sm rounded" id="wish_birthday">
                        <i class="fas fa-paper-plane"></i> @lang('crm::lang.send_wishes')
                    </a>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <h4 class="text-center text-muted"><small>@lang('home.today')</small></h4>
                        <ul class="list-group list-group-unbordered">
                            @forelse($todays_birthdays as $birthday)
                                <li class="list-group-item">
                                    <input type="checkbox" class="contat_id" value="{{$birthday['id']}}"> {{$birthday['name']}}
                                </li>
                            @empty
                                <li class="list-group-item text-center text-muted">No birthdays today</li>
                            @endforelse
                        </ul>
                    </div>
                    <div class="col-md-6 border-left">
                        <h4 class="text-center text-muted"><small>@lang('crm::lang.upcoming')</small></h4>
                        <ul class="list-group list-group-unbordered">
                            @forelse(array_slice($upcoming_birthdays, 0, 5) as $birthday)
                                <li class="list-group-item">
                                    <span class="pull-right label label-info">{{Carbon::createFromFormat('m-d', $birthday['dob'])->format('j M')}}</span>
                                    {{$birthday['name']}}
                                </li>
                            @empty
                                <li class="list-group-item text-center text-muted">No upcoming birthdays</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar column in dashboard -->
        <div class="col-md-4">
            @if(auth()->user()->can('crm.access_all_schedule') || auth()->user()->can('crm.access_own_schedule'))
                <div class="crm-box">
                    <div class="crm-box-header">
                        <h3 class="crm-box-title"><i class="fas fa-clock"></i> 
                            @if(auth()->user()->can('crm.access_all_schedule'))
                                @lang('crm::lang.all_schedules')
                            @else
                                @lang('crm::lang.my_followups')
                            @endif
                        </h3>
                    </div>
                    @php
                        $status_colors = [
                            'scheduled' => 'bg-aqua',
                            'open' => 'bg-yellow',
                            'cancelled' => 'bg-red',
                            'completed' => 'bg-green'
                        ];
                    @endphp
                    @foreach($statuses as $key => $value)
                        <a href="{{action([\Modules\Crm\Http\Controllers\ScheduleController::class, 'index'], ['status' => $key])}}" style="text-decoration: none; color: inherit;">
                            <div class="progress-group">
                                <span class="progress-text">{{$value}}</span>
                                <span class="progress-number"><b>{{$my_follow_ups_arr[$key] ?? 0}}</b></span>
                                <div class="progress sm">
                                    <div class="progress-bar {{ $status_colors[$key] ?? 'bg-gray' }}" style="width: 100%"></div>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif

            @if(config('constants.enable_crm_call_log'))
                <a href="{{action([\Modules\Crm\Http\Controllers\CallLogController::class, 'index'])}}" style="text-decoration: none;">
                    <div class="crm-box bg-gradient-purple" style="color: #fff !important;">
                        <div class="crm-box-header" style="border-bottom-color: rgba(255,255,255,0.2)">
                            <h3 class="crm-box-title" style="color: #fff;"><i class="fas fa-phone"></i> 
                                @if(auth()->user()->can('crm.view_all_call_log'))
                                    @lang('crm::lang.all_users_call_log')
                                @else
                                    @lang('crm::lang.my_call_logs')
                                @endif
                            </h3>
                        </div>
                        <div class="row text-center">
                            <div class="col-xs-4">
                                <h3 class="no-margin">{{$my_call_logs->calls_today ?? 0}}</h3>
                                <small>Today</small>
                            </div>
                            <div class="col-xs-4">
                                <h3 class="no-margin">{{$my_call_logs->calls_yesterday ?? 0}}</h3>
                                <small>Yesterday</small>
                            </div>
                            <div class="col-xs-4">
                                <h3 class="no-margin">{{$my_call_logs->calls_this_month ?? 0}}</h3>
                                <small>Month</small>
                            </div>
                        </div>
                    </div>
                </a>
            @endif
        </div>
    </div>

    @if($is_admin)
        <div class="row">
            <div class="col-md-12">
                @component('components.widget', ['class' => 'box-solid crm-box', 'title' => __('crm::lang.follow_ups_by_user')])
                <div class="row">
                     <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('follow_up_user_date_range', __('report.date_range') . ':') !!}
                            {!! Form::text('follow_up_user_date_range', null, ['placeholder' => __('lang_v1.select_a_date_range'), 'class' => 'form-control', 'readonly']); !!}
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('followup_category_id', __('crm::lang.followup_category') .':*') !!}
                            {!! Form::select('followup_category_id', $followup_category, null, ['class' => 'form-control select2', 'style' => 'width: 100%;', 'placeholder' => __('messages.all')]); !!}
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table" id="follow_ups_by_user_table" style="width: 100%;">
                        <thead>
                            <tr>
                                <th>@lang('role.user')</th>
                                @foreach($statuses as $key => $value)
                                    <th>{{$value}}</th>
                                @endforeach
                                <th>@lang('lang_v1.none')</th>
                                <th>@lang('crm::lang.total_follow_ups')</th>
                            </tr>
                        </thead>
                    </table>
                </div>
                @endcomponent
            </div>
        </div>
    @endif
</section>
@endsection
@section('css')
<style type="text/css">
    .fw-100 {
        font-weight: 100;
    }
    .crm-info-box {
        border-radius: 15px;
        box-shadow: 0 4px 20px 0 rgba(0,0,0,0.05);
        transition: transform 0.3s;
        border: none;
        overflow: hidden;
        margin-bottom: 20px;
    }
    .crm-info-box:hover {
        transform: translateY(-5px);
    }
    .crm-info-box .info-box-icon {
        border-radius: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        height: 100%;
        width: 80px;
    }
    .crm-info-box .info-box-content {
        padding: 15px;
        margin-left: 80px;
    }
    .crm-info-box .info-box-text {
        font-size: 14px;
        font-weight: 600;
        color: #555;
        text-transform: uppercase;
        margin-bottom: 5px;
        display: block;
    }
    .crm-info-box .info-box-number {
        font-size: 24px;
        font-weight: 700;
    }
    
    /* Gradients */
    .bg-gradient-blue { background: linear-gradient(45deg, #4099ff, #73b4ff) !important; color: #fff !important; }
    .bg-gradient-green { background: linear-gradient(45deg, #2ed8b6, #59e0c5) !important; color: #fff !important; }
    .bg-gradient-orange { background: linear-gradient(45deg, #ffb64d, #ffcb80) !important; color: #fff !important; }
    .bg-gradient-purple { background: linear-gradient(45deg, #9368e9, #b89df5) !important; color: #fff !important; }
    .bg-gradient-red { background: linear-gradient(45deg, #ff5370, #ff869a) !important; color: #fff !important; }

    .crm-box {
        border-radius: 15px;
        box-shadow: 0 4px 20px 0 rgba(0,0,0,0.05);
        border: none;
        padding: 15px;
        background: #fff;
        margin-bottom: 20px;
    }
    .crm-box-header {
        border-bottom: 1px solid #f1f1f1;
        padding-bottom: 10px;
        margin-bottom: 15px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .crm-box-title {
        font-size: 18px;
        font-weight: 600;
        color: #32325d;
    }
    .chart-container {
        min-height: 300px;
    }
</style>
@stop
@section('javascript')
	<script src="{{ asset('modules/crm/js/crm.js?v=' . $asset_v) }}"></script>
    @include('crm::reports.report_javascripts')
    <script src="https://code.highcharts.com/highcharts.js"></script>
    <script type="text/javascript">
        $(document).ready(function () {
            // Sources Pie Chart
            Highcharts.chart('source_chart', {
                chart: { type: 'pie', height: 300 },
                title: { text: null },
                plotOptions: {
                    pie: {
                        innerSize: '60%',
                        dataLabels: { enabled: false },
                        showInLegend: true
                    }
                },
                series: [{
                    name: 'Leads',
                    data: [
                        @foreach($sources as $source)
                            {
                                name: '{{$source->name}}',
                                y: {{ !empty($leads_count_by_source[$source->id]) ? $leads_count_by_source[$source->id]['count'] : 0 }}
                            },
                        @endforeach
                    ]
                }],
                credits: { enabled: false }
            });

            // Life Stage Bar Chart
            Highcharts.chart('life_stage_chart', {
                chart: { type: 'bar', height: 300 },
                title: { text: null },
                xAxis: {
                    categories: [@foreach($life_stages as $life_stage) '{{$life_stage->name}}', @endforeach],
                },
                yAxis: { title: { text: 'Count' } },
                legend: { enabled: false },
                series: [{
                    name: 'Leads',
                    color: '#4099ff',
                    data: [@foreach($life_stages as $life_stage) {{ !empty($leads_by_life_stage[$life_stage->id]) ? count($leads_by_life_stage[$life_stage->id]) : 0 }}, @endforeach]
                }],
                credits: { enabled: false }
            });

            $(document).on('click', '#wish_birthday', function () {
                var url = $(this).data('href');
                var contact_ids = [];
                $("input.contat_id").each(function(){
                    if ($(this).is(":checked")) {
                        contact_ids.push($(this).val());
                    }
                });

                if (_.isEmpty(contact_ids)) {
                    alert("{{__('crm::lang.plz_select_user')}}");
                } else {
                    location.href = url+'?contact_ids='+contact_ids;
                }
            });

            @if(config('constants.enable_crm_call_log'))
                all_users_call_log = $("#all_users_call_log").DataTable({
                            processing: true,
                            serverSide: true,
                            scrollY: "75vh",
                            scrollX: true,
                            scrollCollapse: true,
                            fixedHeader: false,
                            'ajax': {
                                url: "{{action([\Modules\Crm\Http\Controllers\CallLogController::class, 'allUsersCallLog'])}}"
                            },
                            columns: [
                                { data: 'username', name: 'u.username' },
                                { data: 'calls_today', searchable: false },
                                { data: 'calls_yesterday', searchable: false },
                                { data: 'all_calls', searchable: false }
                            ],
                        });
            @endif
        });
    </script>
@endsection