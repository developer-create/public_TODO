@extends('layouts.app')
@section('title', 'Employee Daily Reports')

@section('content')
<section class="content-header">
    <h1>Employee Daily Reports</h1>
</section>

<section class="content">
    <div class="box box-solid">
        <div class="box-header">
            <a href="{{ action([\App\Http\Controllers\EmployeeDailyReportController::class, 'create']) }}" class="btn btn-primary pull-right">
                <i class="fa fa-plus"></i> Add
            </a>
        </div>
        <div class="box-body table-responsive">
            <table class="table table-bordered table-striped" id="employee_daily_report_table">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>@lang('essentials::lang.department')</th>
                        <th>Employee Report</th>
                        <th>Report Date</th>
                        <th>Shift Time</th>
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
        var employee_daily_report_table = $('#employee_daily_report_table').DataTable({
            processing: true,
            serverSide: true,
            ajax: "{{ action([\App\Http\Controllers\EmployeeDailyReportController::class, 'index']) }}",
            aaSorting: [[5, 'desc']],
            columns: [
                { data: 'employee_name', name: 'employee_name' },
                { data: 'department_name', name: 'department.name' },
                { data: 'report_name', name: 'employee_reports.name' },
                { data: 'report_date', name: 'employee_daily_reports.report_date' },
                { data: 'shift_time', name: 'employee_daily_reports.shift_time' },
                { data: 'created_at', name: 'employee_daily_reports.created_at' },
                { data: 'created_by_name', name: 'created_by_name' },
                { data: 'action', name: 'action', searchable: false, orderable: false }
            ]
        });

        $(document).on('click', '.delete_employee_daily_report', function () {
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
                                employee_daily_report_table.ajax.reload();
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
