@extends('layouts.app')
@section('title', 'Management Daily Reports')

@section('content')
<section class="content-header">
    <h1>Management Daily Reports</h1>
</section>

<section class="content">
    <div class="row">
        <div class="col-md-12">
            @component('components.filters', ['title' => __('report.filters')])
                <div class="col-md-3">
                    <div class="form-group">
                        {!! Form::label('mdr_date_range', __('report.date_range') . ':') !!}
                        {!! Form::text('mdr_date_range', null, ['placeholder' => __('lang_v1.select_a_date_range'), 'class' => 'form-control', 'id' => 'mdr_date_range', 'readonly']) !!}
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        {!! Form::label('prepared_by_user_id', 'Prepared By:') !!}
                        {!! Form::select('prepared_by_user_id', $users, null, ['class' => 'form-control select2', 'id' => 'prepared_by_user_id', 'placeholder' => __('report.all'), 'style' => 'width:100%']) !!}
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        {!! Form::label('mdr_department', 'Department:') !!}
                        {!! Form::select('mdr_department', $departments, null, ['class' => 'form-control select2', 'id' => 'mdr_department', 'placeholder' => __('report.all'), 'style' => 'width:100%']) !!}
                    </div>
                </div>
            @endcomponent
        </div>
    </div>

    <div class="box box-solid">
        <div class="box-header">
            <a href="{{ action([\App\Http\Controllers\ManagementDailyReportController::class, 'create']) }}" class="btn btn-primary pull-right">
                <i class="fa fa-plus"></i> Add
            </a>
        </div>
        <div class="box-body table-responsive">
            <table class="table table-bordered table-striped" id="management_daily_report_table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Prepared By</th>
                        <th>Department</th>
                        <th>Created Date</th>
                        <th>Created By</th>
                        <th>Actions</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</section>
@endsection

@section('javascript')
<script type="text/javascript">
    $(document).ready(function () {
        mdr_table = $('#management_daily_report_table').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ action([\App\Http\Controllers\ManagementDailyReportController::class, 'index']) }}",
                data: function (d) {
                    if ($('#mdr_date_range').val()) {
                        d.start_date = $('#mdr_date_range').data('daterangepicker').startDate.format('YYYY-MM-DD');
                        d.end_date = $('#mdr_date_range').data('daterangepicker').endDate.format('YYYY-MM-DD');
                    }
                    d.prepared_by_user_id = $('#prepared_by_user_id').val();
                    d.department = $('#mdr_department').val();
                }
            },
            aaSorting: [[0, 'desc']],
            columns: [
                { data: 'report_date', name: 'management_daily_reports.report_date' },
                { data: 'prepared_by_name', name: 'prepared_by_name' },
                { data: 'department', name: 'management_daily_reports.department' },
                { data: 'created_at', name: 'management_daily_reports.created_at' },
                { data: 'created_by_name', name: 'created_by_name' },
                { data: 'action', name: 'action', searchable: false, orderable: false }
            ]
        });

        $('#mdr_date_range').daterangepicker(
            dateRangeSettings,
            function (start, end) {
                $('#mdr_date_range').val(start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format));
                mdr_table.ajax.reload();
            }
        );
        $('#mdr_date_range').on('cancel.daterangepicker', function () {
            $('#mdr_date_range').val('');
            mdr_table.ajax.reload();
        });

        $('#prepared_by_user_id, #mdr_department').change(function () {
            mdr_table.ajax.reload();
        });

        $(document).on('click', '.delete_mdr', function () {
            var href = $(this).data('href');
            swal({
                title: LANG.sure,
                icon: 'warning',
                buttons: true,
                dangerMode: true,
            }).then(function (willDelete) {
                if (willDelete) {
                    $.ajax({
                        method: 'DELETE',
                        url: href,
                        dataType: 'json',
                        success: function (result) {
                            if (result.success) {
                                toastr.success(result.msg);
                                mdr_table.ajax.reload();
                            } else {
                                toastr.error(result.msg);
                            }
                        },
                        error: function () {
                            toastr.error('Something went wrong.');
                        }
                    });
                }
            });
        });
    });
</script>
@endsection
